<?php /* #?ini charset="utf-8"?

[ExtensionSettings]
DesignExtensions[]=exp_video_facade

# The operator video_facade (and so the custom tag) asks for both files itself through ezjscore
# (ezcss_require / ezscript_require), which every pagelayout using ezcss_load / ezscript_load honors.
# For a pagelayout that only reads these lists, they are listed here as well; ezjscore loads a file once.
[StylesheetSettings]
FrontendCSSFileList[]=exp-video-facade.css

[JavaScriptSettings]
FrontendJavaScriptList[]=exp-video-facade.js

*/ ?>
