<?php

declare(strict_types=1);

namespace MauticPlugin\MauticPatchesBundle\Service\ContactChannels;

use Mautic\LeadBundle\Entity\FrequencyRule;
use Mautic\LeadBundle\Entity\FrequencyRuleRepository;
use Mautic\LeadBundle\Entity\DoNotContact as DNC;
use Mautic\LeadBundle\Entity\Lead;
use Mautic\LeadBundle\Model\DoNotContact;
use Mautic\LeadBundle\Model\LeadModel;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The batch of the contact list header "Alterar canais", changing ONLY the channels the user marked with Alterar. Core's batch
 * (ChannelBundle ChannelActionModel + FrequencyActionModel) writes EVERY channel for every contact: a channel left unchecked is
 * blocked (Do Not Contact) and its frequency cleared. Here a channel without Alterar is not touched at all, and the preferred channel
 * changes only when the Preferido box is on a channel that has Alterar.
 */
class AlteredChannelsBatch
{
    public function __construct(
        private LeadModel $contactModel,
        private DoNotContact $doNotContact,
        private FrequencyRuleRepository $frequencyRuleRepository,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<int|string> $contactIds
     * @param array<string, mixed> $params the contact_channels form: alter[], subscribed_channels[], preferred_channel, frequency_number_<ch>, ...
     *
     * @return int how many contacts were changed
     */
    public function update(array $contactIds, array $params): int
    {
        $allChannels = array_values($this->contactModel->getPreferenceChannels());
        $altered     = array_values(array_intersect((array) ($params['alter'] ?? []), $allChannels));
        if ([] === $altered) {
            return 0;
        }

        $subscribed = (array) ($params['subscribed_channels'] ?? []);
        // Core's form always posts a preferred channel (a select without placeholder): only trust it when the user touched Preferido.
        $preferred  = !empty($params['preferred_touched']) ? ($params['preferred_channel'] ?? null) : null;
        $changed    = 0;

        foreach ($this->contactModel->getLeadsByIds($contactIds) as $contact) {
            if (!$this->contactModel->canEditContact($contact)) {
                continue;
            }
            foreach ($altered as $channel) {
                $this->subscribe($contact, $channel, in_array($channel, $subscribed, true));
                $this->frequency($contact, $channel, $params, null !== $preferred && in_array($preferred, $altered, true) ? $preferred === $channel : null);
            }
            if (null !== $preferred && in_array($preferred, $altered, true)) {
                foreach (array_diff($allChannels, $altered) as $other) {
                    $rule = $contact->getFrequencyRules()->toArray()[$other] ?? null;
                    if ($rule instanceof FrequencyRule && $rule->isPreferredChannel()) {
                        $rule->setPreferredChannel(false);
                        $this->frequencyRuleRepository->saveEntity($rule);
                    }
                }
            }
            ++$changed;
        }

        return $changed;
    }

    /** Same rule as core: resubscribe only a contact that did not opt out themselves; block the rest. */
    private function subscribe(Lead $contact, string $channel, bool $on): void
    {
        if ($on) {
            $isChannel = array_key_exists($channel, $this->contactModel->getContactChannels($contact));
            if (!$isChannel && DNC::UNSUBSCRIBED !== $this->doNotContact->isContactable($contact, $channel)) {
                $this->doNotContact->removeDncForContact($contact->getId(), $channel);
            }

            return;
        }

        $this->doNotContact->addDncForContact($contact->getId(), $channel, DNC::MANUAL, $this->translator->trans('mautic.lead.event.donotcontact_manual'));
    }

    /** @param array<string, mixed> $params */
    private function frequency(Lead $contact, string $channel, array $params, ?bool $isPreferred): void
    {
        $rule = $contact->getFrequencyRules()->toArray()[$channel] ?? new FrequencyRule();
        $rule->setChannel($channel);
        $rule->setLead($contact);
        if (!$rule->getDateAdded()) {
            $rule->setDateAdded(new \DateTime());
        }
        if (!empty($params['frequency_number_'.$channel]) && !empty($params['frequency_time_'.$channel])) {
            $rule->setFrequencyNumber((int) $params['frequency_number_'.$channel]);
            $rule->setFrequencyTime($params['frequency_time_'.$channel]);
        } else {
            $rule->setFrequencyNumber(null);
            $rule->setFrequencyTime(null);
        }
        if (!empty($params['contact_pause_start_date_'.$channel])) {
            $rule->setPauseFromDate(new \DateTime($params['contact_pause_start_date_'.$channel]));
        }
        if (!empty($params['contact_pause_end_date_'.$channel])) {
            $rule->setPauseToDate(new \DateTime($params['contact_pause_end_date_'.$channel]));
        }
        if (null !== $isPreferred) {
            $rule->setPreferredChannel($isPreferred);
        }
        $contact->addFrequencyRule($rule);
        $this->frequencyRuleRepository->saveEntity($rule);
    }
}
