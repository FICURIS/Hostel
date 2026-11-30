<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Room;

class RoomController extends Controller
{
    public function index(Request $request)
{
    $request->validate([
        'check_in' => 'nullable|date|after_or_equal:today',
        'check_out' => 'nullable|date|after:check_in',
    ]);

    $checkIn = $request->input('check_in');
    $checkOut = $request->input('check_out');

    $query = \App\Models\Room::query();

    if ($checkIn && $checkOut) {
        $query->whereHas('beds', function ($bedQuery) use ($checkIn, $checkOut) {
            $bedQuery->whereDoesntHave('applications', function ($appQuery) use ($checkIn, $checkOut) {
                $appQuery->whereIn('status', ['Новая', 'Подтверждена', 'Заселение'])
                         ->where('check_in', '<', $checkOut)
                         ->where('check_out', '>', $checkIn);
            });
        });
    }

    $rooms = $query->with(['beds' => function ($query) use ($checkIn, $checkOut) {
        if ($checkIn && $checkOut) {
            $query->whereDoesntHave('applications', function ($appQuery) use ($checkIn, $checkOut) {
                $appQuery->whereIn('status', ['Новая', 'Подтверждена', 'Заселение'])
                         ->where('check_in', '<', $checkOut)
                         ->where('check_out', '>', $checkIn);
            });
        }
    }])->get();

    return view('rooms.index', compact('rooms'));
}
}