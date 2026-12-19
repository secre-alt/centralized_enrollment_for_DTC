@if($errors->any())
    <div class="alert alert-danger" role="alert" tabindex="-1" data-exam-errors>
        <strong>Please review your submission.</strong>
        <ul class="mb-0">
            @foreach($errors->messages() as $field => $messages)
                @foreach($messages as $message)
                    <li data-error-field="{{ $field }}">{{ $message }}</li>
                @endforeach
            @endforeach
        </ul>
    </div>
@endif
