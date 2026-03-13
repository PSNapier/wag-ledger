<?php

namespace App\Concerns;

use App\Models\Location;

trait HasCurrentLocation
{
    public function currentLocationId(): ?int
    {
        return session('current_location_id');
    }

    public function currentLocation(): ?Location
    {
        $id = $this->currentLocationId();

        return $id ? Location::find($id) : null;
    }
}
