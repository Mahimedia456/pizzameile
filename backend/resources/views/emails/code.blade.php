@extends('emails.layout')
@section('content')
<h1 style="font-size:24px">{{ $purpose==='reset'?'Passwort zurücksetzen':'E-Mail bestätigen' }}</h1><p>Verwende diesen Code in der Pizza Meile App.</p><p style="background:#F7F5F3;border-radius:12px;padding:22px;text-align:center;font-size:32px;letter-spacing:7px;font-weight:bold;color:#C83A0B">{{ $code }}</p><p>Der Code ist 10 Minuten gültig. Gib ihn nicht an andere Personen weiter.</p><p style="color:#68645F;font-size:13px">Wenn du diese Anfrage nicht gestellt hast, kannst du die E-Mail ignorieren.</p>
@endsection
