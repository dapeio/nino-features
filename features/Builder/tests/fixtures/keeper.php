<?php
declare(strict_types=1);

/**
 *	What answers the hook of the Builder for the blocks that are kept, in a suite that has no feature of its own to do it: an account that holds the right it is given is allowed to keep a
 *	block, and the block is written with \Nino\Modules\Builder\Admin::adopt(), as a feature that keeps blocks does it after its own checks.
 *
 *	Usage: require __DIR__. '/fixtures/keeper.php'; builderKeeper( $site, '/_admin/probe/keep' );
 */

function builderKeeper( array &$appData, string $right ): void {

	\Nino\Callbacks::registerCallback( $appData, \Nino\Modules\Builder::KEEP, static function( array &$appData, array &$event ) use ( $right ): void {

		if( $event['check'] === true ) {
			$event['allowed'] = $event['allowed'] === true || \Nino\Auth::checkPermission( $appData, $right ) === true;
			return;
		}

		$event['answered'] = true;

		if( \Nino\Admin\Admin::guardPerm( $appData, $event['request'], $right ) === true )
			\Nino\Modules\Builder\Admin::adopt( $appData, $event['request'] );
	} );
}
