<?php
/**
 * Stands in for the footer of the theme when a template of a plugin asks for it.
 *
 * @package Blocklify
 */

defined( 'ABSPATH' ) || exit;

Blocklify\Builder\Frame::swap_back();
echo '</div>';
Blocklify\Builder\Frame::close();
