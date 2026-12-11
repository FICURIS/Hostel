<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Application;
use App\Models\Bed;

class ApplicationController extends Controller
{
    public function index()
    {
        $applications = Application::with(['bed.room'])->where('user_id', Auth::id())->orderBy('created_at','desc')->get();
        return view('applications.index', compact('applications'));
    }
    public function create(Request $request)
    {
        $bed = Bed::with('room')->findOrFail($request->query('bed_id'));
        
        $checkIn = $request->query('check_in');
        $checkOut = $request->query('check_out');

        // Если обе даты переданы — фильтруем, иначе показываем ВСЕ места
        if ($checkIn && $checkOut) {
            $availableBeds = Bed::where('room_id', $bed->room_id)
                ->whereDoesntHave('applications', function ($query) use ($checkIn, $checkOut) {
                    $query->whereIn('status', ['Новая', 'Подтверждена', 'Заселение'])
                          ->where('check_in', '<', $checkOut)
                          ->where('check_out', '>', $checkIn);
                })
                ->orderBy('number')
                ->get();
        } else {
            // Если дат нет, показываем все места этого номера
            $availableBeds = Bed::where('room_id', $bed->room_id)
                ->orderBy('number')
                ->get();
        }

        return view('applications.create', compact('bed', 'availableBeds', 'checkIn', 'checkOut'));
    }


    public function store(Request $request)
    {
        $request->validate([
            'bed_id' => 'required|exists:beds,id',
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'payment_method' => 'required|string',
        ]);

        $isOccupied = Application::where('bed_id', $request->bed_id)->whereIn('status', ['Новая','Подтверждена','Заселение'])->where(function ($query) use ($request) {
            $query->where('check_in', '<', $request->check_out)
            ->where('check_out', '>', $request->check_in);
        })
        -> exists();

        if ($isOccupied) {
            return back()->withErrors(['bed_id' => 'К сожалению, это место уже занято на выбранные даты.'])->withInput();
        }

        if ($request->payment_method === 'Картой онлайн') {
        return redirect()->route('applications.payment', [
            'bed_id' => $request->bed_id,
            'check_in' => $request->check_in,
            'check_out' => $request->check_out,
        ]);
    }

        Application::create([
            'user_id' => Auth::id(),
            'bed_id' => $request->bed_id,
            'check_in' => $request->check_in,
            'check_out' => $request->check_out,
            'status' => 'Новая',
            'payment_method' => $request->payment_method,
        ]);

        return redirect()->route('applications.index')->with('success', 'Заявка успешно создана и отправлена на рассмотрение!');
    }

    public function showPayment(Request $request)
    {
        $bed = Bed::with('room')->findOrFail($request->bed_id);
        $check_in = $request->check_in;
        $check_out = $request->check_out;
    
        return view('applications.payment', compact('bed', 'check_in', 'check_out'));
    }

    public function processPayment(Request $request)
    {
        $request->validate([
            'bed_id' => 'required|exists:beds,id',
            'check_in' => 'required|date|after_or_equal:today',
            'check_out' => 'required|date|after:check_in',
            'card_number' => ['required', 'string', 'regex:/^[\d\s]{16,19}$/'],
            'card_expiry' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])\/?([0-9]{2})$/'],
            'card_cvc' => ['required', 'string', 'regex:/^\d{3}$/'],
        ], [
            'card_number.regex' => 'Номер карты должен содержать только цифры (от 16 до 19 символов).',
            'card_expiry.regex' => 'Срок действия должен быть в формате ММ/ГГ.',
            'card_cvc.regex' => 'CVC-код должен состоять из 3 цифр.',
        ]);

        Application::create([
            'user_id' => Auth::id(),
            'bed_id' => $request->bed_id,
            'check_in' => $request->check_in,
            'check_out' => $request->check_out,
            'status' => 'Новая',
            'payment_method' => 'Картой онлайн',
        ]);

        return redirect()->route('applications.index')->with('success', 'Оплата прошла успешно! Заявка подтверждена.');
    }

    public function cancel(Application $application)
    {
        if ($application->user_id !== auth()->id()) {
            abort(403, 'Вы не можете отменить чужую заявку.');
        }

        if (in_array($application->status, ['Новая', 'Подтверждена'])) {
            $application->update(['status' => 'Отменена']);
            return back()->with('success', 'Заявка №' . $application->id . ' успешно отменена.');
        }

        return back()->withErrors(['error' => 'Эту заявку нельзя отменить (статус: ' . $application->status . ').']);
    }

    public function getAvailableBeds(Request $request)
    {
        $roomId = $request->input('room_id');
        $checkIn = $request->input('check_in');
        $checkOut = $request->input('check_out');

        // Если даты не переданы, возвращаем ВСЕ кровати этого номера
        if (!$checkIn || !$checkOut) {
            $beds = Bed::where('room_id', $roomId)->orderBy('number')->get();
            return response()->json($beds);
        }

        // Если даты есть, фильтруем занятые
        $beds = Bed::where('room_id', $roomId)
            ->whereDoesntHave('applications', function ($query) use ($checkIn, $checkOut) {
                $query->whereIn('status', ['Новая', 'Подтверждена', 'Заселение'])
                      ->where('check_in', '<', $checkOut)
                      ->where('check_out', '>', $checkIn);
            })
            ->orderBy('number')
            ->get();

        return response()->json($beds);
    }
}
