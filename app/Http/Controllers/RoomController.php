<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Room;

class RoomController extends Controller
{
    public function index(Request $request)
{
    $checkIn = $request->input('check_in');
    $checkOut = $request->input('check_out');

    $query = \App\Models\Room::query();

    if ($checkIn && $checkOut) {
        // 1. Фильтруем сами комнаты (если есть хотя бы одна свободная кровать)
        $query->whereHas('beds', function ($bedQuery) use ($checkIn, $checkOut) {
            // ВОТ ЗДЕСЬ БЫЛА ОШИБКА: используем $bedQuery, а не $query!
            $bedQuery->whereDoesntHave('applications', function ($appQuery) use ($checkIn, $checkOut) {
                $appQuery->whereIn('status', ['Новая', 'Подтверждена', 'Заселение'])
                         ->where('check_in', '<', $checkOut)
                         ->where('check_out', '>', $checkIn);
            });
        });
    }

    // 2. Загружаем комнаты и оставляем в них только свободные кровати (чтобы вывести их в select)
    $rooms = $query->with(['beds' => function ($bedQuery) use ($checkIn, $checkOut) {
        if ($checkIn && $checkOut) {
            $bedQuery->whereDoesntHave('applications', function ($appQuery) use ($checkIn, $checkOut) {
                $appQuery->whereIn('status', ['Новая', 'Подтверждена', 'Заселение'])
                         ->where('check_in', '<', $checkOut)
                         ->where('check_out', '>', $checkIn);
            });
        }
    }])->get();

    return view('rooms.index', compact('rooms'));
}
}