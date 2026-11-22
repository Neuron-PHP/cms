<?php

use Phinx\Migration\AbstractMigration;

/**
 * Add a color_scheme column to the users table.
 *
 * Holds the user's colour scheme preference: 'system' (follow the operating
 * system), 'light' or 'dark'. Existing users get 'system'.
 */
class AddColorSchemeToUsers extends AbstractMigration
{
	/**
	 * Add column to users table
	 */
	public function change()
	{
		$table = $this->table( 'users' );

		if( !$table->hasColumn( 'color_scheme' ) )
		{
			$table->addColumn( 'color_scheme', 'string', [
				'limit' => 10,
				'default' => 'system',
				'null' => false,
				'after' => 'timezone'
			]);
		}

		$table->update();
	}
}
