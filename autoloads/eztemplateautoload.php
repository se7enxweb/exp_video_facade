<?php
/**
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_video_facade
 */

$eZTemplateOperatorArray = array();
$eZTemplateOperatorArray[] = array(
    'script' => 'extension/exp_video_facade/autoloads/expvideofacadeoperators.php',
    'class' => 'expVideoFacadeOperators',
    'operator_names' => array( 'video_facade', 'video_facade_data', 'video_url_parse' ),
);
