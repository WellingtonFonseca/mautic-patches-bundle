// Loads the meaning -> color map of the badges (Assets/js/badge-color.js) the way the browser has it: on `window`. Require it before the script under test.
'use strict';

global.window = global.window || {};
require('../../Assets/js/badge-color.js');

module.exports = global.window;
