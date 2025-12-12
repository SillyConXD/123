@extends('layouts.app')
@section('content')
<div class="container my-3">
  <h3 class="mb-3">{{ $title ?? $slug ?? 'Page' }}</h3>
  {{-- намеренно "плохо": сырое содержимое из БД --}}
  {!! $content ?? '' !!}
</div>
@endsection
