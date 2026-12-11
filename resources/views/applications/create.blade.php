@extends('layouts.main')

@section('header-title')
    Оформление брони
@endsection

@section('content')
<div class="main-container">
    <h1 class="page-title">Оформление брони</h1>

    @if($errors->any())
        <div class="block-errors" style="margin-bottom: 20px;">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="auth-card" style="max-width: 600px; margin: 0 auto;">
        <h2>{{ $bed->room->title }}</h2>
        <p>Цена: {{ $bed->room->price }} ₽ / ночь</p>

        <!-- Передаем ID комнаты в скрытом поле для JS -->
        <input type="hidden" id="current_room_id" value="{{ $bed->room_id }}">

        <form action="{{ route('applications.store') }}" method="POST">
            @csrf
            
            <!-- Выбор места -->
            <div class="form-group">
                <label for="bed_id">Выберите место:</label>
                <select name="bed_id" id="bed_id" class="form-select" required>
                    @foreach($availableBeds as $availableBed)
                        <option value="{{ $availableBed->id }}" {{ $availableBed->id == $bed->id ? 'selected' : '' }}>
                            Место №{{ $availableBed->number }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Даты -->
            <div class="form-group">
                <label for="check_in">Дата заезда</label>
                <input type="date" name="check_in" id="check_in" required min="{{ now()->toDateString() }}" value="{{ $checkIn ?? old('check_in') }}">
            </div>

            <div class="form-group">
                <label for="check_out">Дата выезда</label>
                <input type="date" name="check_out" id="check_out" required min="{{ now()->addDay()->toDateString() }}" value="{{ $checkOut ?? old('check_out') }}">
            </div>

            <!-- Оплата -->
            <div class="payment-section">
                <label>Способ оплаты</label>
                <div class="payment-options">
                    <label>
                        <input type="radio" name="payment_method" value="При заезде" checked> При заезде
                    </label>
                    <label>
                        <input type="radio" name="payment_method" value="Картой онлайн"> Картой онлайн
                    </label>
                </div>
            </div>

            <button type="submit" class="btn-book" style="width: 100%; margin-top: 25px;">Подтвердить бронирование</button>
        </form>
    </div>
</div>

<!-- СКРИПТ ДЛЯ ОБНОВЛЕНИЯ СПИСКА МЕСТ -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    const bedSelect = document.getElementById('bed_id');
    const roomId = document.getElementById('current_room_id').value;

    function updateBeds() {
        const checkIn = checkInInput.value;
        const checkOut = checkOutInput.value;

        // Если даты введены не полностью, не делаем запрос (или можно сбрасывать)
        if (!checkIn || !checkOut) return;

        // Делаем AJAX запрос
        fetch(`{{ route('applications.available-beds') }}?room_id=${roomId}&check_in=${checkIn}&check_out=${checkOut}`)
            .then(response => response.json())
            .then(data => {
                // Очищаем текущий список
                bedSelect.innerHTML = '';

                if (data.length === 0) {
                    // Если мест нет
                    const option = document.createElement('option');
                    option.text = 'На эти даты свободных мест нет';
                    option.value = '';
                    bedSelect.appendChild(option);
                    bedSelect.disabled = true; // Блокируем выбор
                } else {
                    // Если есть места - заполняем
                    bedSelect.disabled = false;
                    data.forEach(bed => {
                        const option = document.createElement('option');
                        option.value = bed.id;
                        option.text = `Место №${bed.number}`;
                        bedSelect.appendChild(option);
                    });
                }
            })
            .catch(error => console.error('Ошибка при загрузке мест:', error));
    }

    // Отслеживаем изменения дат
    checkInInput.addEventListener('change', updateBeds);
    checkOutInput.addEventListener('change', updateBeds);
});
</script>
@endsection