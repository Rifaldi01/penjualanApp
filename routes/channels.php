<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('sidebar.{divisi}', function ($user, $divisi) {

    return (int)$user->divisi_id === (int)$divisi;

});

Broadcast::channel('integration.division.{divisionId}', function ($user, $divisionId) {
    return $user->hasRole('gudang') && (int) $user->divisi_id === (int) $divisionId;
});
