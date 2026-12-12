<?php
declare(strict_types=1);

namespace Nino\Modules\CrmExercises {

	use Nino\Modules\Files;
	use Nino\Modules\Files\Store;

	/**
	 *	Surface		What the package gives the page /crm besides its script, style sheet and words: its part of the data block, which the script reads with kit.data( 'crm-exercises' ). It holds what the account may do with the library
	 *						- elements, whether it holds the permission of the Elements panel (the exercises are elements, and every action elements/* asks for it), and files, whether it holds the permission of the panel of Files (every action that writes a
	 *						medium asks for it as well) -, the language the exercises are written in (native: a save of an element names one) and the size of a chunk of an upload as Files wants it (chunk). It holds nothing of an exercise; what
	 *						the account may do with it, field by field, is told by each answer of the actions. A permission that is missing is a sentence on the page and no button: the data are what the page draws by, the actions are what decides.
	 *
	 *	@package						Dape/Nino
	 */
	class Surface {

		/**	The permission of the Elements panel, which the actions elements/* of the endpoint ask for	*/
		public const string ELEMENTS = '/_admin/elements/manage';

		/**
		 *	@param		array 		&$appData
		 *
		 *	@return 	array											elements, files, native and chunk
		 */
		public static function data( array &$appData ): array {

			return [
				'elements'	=> \Nino\Auth::checkPermission( $appData, self::ELEMENTS ),
				'files'			=> \Nino\Auth::checkPermission( $appData, Files::MANAGE_PERM ),
				'native'		=> \Nino\Locales::getNativeLocale( $appData ),
				'chunk'			=> Store::chunkBytes( $appData ),
			];
		}
	}
}
