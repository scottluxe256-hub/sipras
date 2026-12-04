<?php

namespace App\Services;

use LogicException;

class SchoolLocationVerifier
{
    public function verify(float $latitude, float $longitude, float $accuracyMeters): string
    {
        $schoolLatitude = config('services.sipras.school_location.latitude');
        $schoolLongitude = config('services.sipras.school_location.longitude');

        if (blank($schoolLatitude) && blank($schoolLongitude)) {
            return 'unverified';
        }

        if (
            ! is_numeric($schoolLatitude)
            || ! is_numeric($schoolLongitude)
            || (float) $schoolLatitude < -90
            || (float) $schoolLatitude > 90
            || (float) $schoolLongitude < -180
            || (float) $schoolLongitude > 180
        ) {
            throw new LogicException('Koordinat SIPRAS_SCHOOL_LATITUDE dan SIPRAS_SCHOOL_LONGITUDE harus diisi dengan koordinat yang valid.');
        }

        $radiusMeters = (int) config('services.sipras.school_location.radius_meters');

        if ($radiusMeters < 1) {
            throw new LogicException('SIPRAS_SCHOOL_RADIUS_METERS harus lebih besar dari nol.');
        }

        $distanceMeters = $this->distanceBetween(
            $latitude,
            $longitude,
            (float) $schoolLatitude,
            (float) $schoolLongitude,
        );

        if ($distanceMeters - $accuracyMeters > $radiusMeters) {
            return 'outside';
        }

        if ($distanceMeters + $accuracyMeters <= $radiusMeters) {
            return 'inside';
        }

        return 'uncertain';
    }

    private function distanceBetween(float $latitude, float $longitude, float $schoolLatitude, float $schoolLongitude): float
    {
        $earthRadiusMeters = 6_371_000;
        $latitudeDifference = deg2rad($schoolLatitude - $latitude);
        $longitudeDifference = deg2rad($schoolLongitude - $longitude);
        $distanceFactor = sin($latitudeDifference / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($schoolLatitude))
            * sin($longitudeDifference / 2) ** 2;

        return $earthRadiusMeters * 2 * atan2(sqrt($distanceFactor), sqrt(1 - $distanceFactor));
    }
}
