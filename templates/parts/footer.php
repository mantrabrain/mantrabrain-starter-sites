<?php
/**
 * Stands in for the footer of the theme when a template of a plugin asks for it.
 *
 * @package Mantrio
 */

defined( 'ABSPATH' ) || exit;

Mantrio\Builder\Frame::swap_back();
echo '</div>';
Mantrio\Builder\Frame::close();
