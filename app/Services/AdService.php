<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class AdService
{
    /**
     * GenePOS shows only its own local ads. Remote platform ads are
     * intentionally disabled so no upstream branding appears in the app.
     */
    public function getAds(): array
    {
        return Cache::remember( 'genepos_ads', 60 * 60 * 24, function () {
            return $this->getDefaultAds();
        } );
    }

    /**
     * Determine which ad to show for the given user on the current route.
     *
     * @param User $user
     */
    public function getAdToDisplay( $user, ?string $routeName ): ?array
    {
        // Check if the user has snoozed ads
        $userOptions = new UserOptions( $user->id );
        if ( $userOptions->get( 'snooze_ads_24h' ) === 'yes' ) {
            return null;
        }

        $allAds = $this->getAds();
        $validAds = [];

        foreach ( $allAds as $ad ) {
            $adRoutes = $ad['routes'] ?? [];
            $strict = $ad['strict'] ?? false;

            if ( $strict ) {
                if ( in_array( $routeName, $adRoutes ) ) {
                    $validAds[] = $ad;
                }
            } else {
                $validAds[] = $ad;
            }
        }

        if ( empty( $validAds ) ) {
            return null;
        }

        // Randomly pop one
        return $validAds[array_rand( $validAds )];
    }

    /**
     * Fallback preconfigured ads
     */
    private function getDefaultAds(): array
    {
        /**
         * GenePOS has no marketplace promotions: no ads are shown.
         */
        return [];
    }
}
