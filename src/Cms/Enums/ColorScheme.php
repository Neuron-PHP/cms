<?php

namespace Neuron\Cms\Enums;

/**
 * A user's colour scheme preference.
 *
 * SYSTEM follows the operating system (prefers-color-scheme); LIGHT and DARK
 * override it. Layouts read the preference through color_scheme_attributes().
 *
 * @package Neuron\Cms\Enums
 */
enum ColorScheme: string
{
	case SYSTEM = 'system';
	case LIGHT = 'light';
	case DARK = 'dark';

	/**
	 * Get all scheme values as an array
	 *
	 * @return array<string>
	 */
	public static function values(): array
	{
		return array_map( fn( $case ) => $case->value, self::cases() );
	}

	/**
	 * Get scheme label for display
	 *
	 * @return string
	 */
	public function label(): string
	{
		return match( $this )
		{
			self::SYSTEM => 'Match my device',
			self::LIGHT => 'Light',
			self::DARK => 'Dark',
		};
	}
}
