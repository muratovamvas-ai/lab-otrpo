@extends('layouts.app')

@section('title', 'Профиль')

@section('content')
  <h1 class="h3 mb-4">Профиль и доступ к API</h1>

  <div class="row g-4">

    {{-- Данные пользователя --}}
    <div class="col-lg-4">
      <div class="card shadow-sm h-100">
        <div class="card-header"><h2 class="h5 mb-0">Пользователь</h2></div>
        <div class="card-body">
          <dl class="mb-0">
            <dt>Имя</dt>
            <dd>{{ $user->name }}</dd>
            <dt>Логин</dt>
            <dd>{{ $user->username }}</dd>
            <dt>Email</dt>
            <dd>{{ $user->email }}</dd>
            <dt>Роль</dt>
            <dd class="mb-0">{{ $user->isAdmin() ? 'администратор' : 'пользователь' }}</dd>
          </dl>
        </div>
      </div>
    </div>

    {{-- OAuth2-токены (Laravel Passport) --}}
    <div class="col-lg-8">
      <div class="card shadow-sm">
        <div class="card-header"><h2 class="h5 mb-0">OAuth2-токены (Laravel Passport)</h2></div>
        <div class="card-body">

          {{-- Только что созданный токен: показывается один раз --}}
          @if ($newToken)
            <div class="alert alert-warning">
              <p class="mb-2"><strong>Ваш новый токен.</strong> Скопируйте его сейчас: после обновления страницы он больше не покажется.</p>
              <textarea class="form-control font-monospace small" rows="5" readonly onclick="this.select()">{{ $newToken }}</textarea>
            </div>
          @endif

          <form action="{{ route('profile.tokens.store') }}" method="POST" class="needs-validation row g-2 align-items-start mb-4" novalidate>
            @csrf
            <div class="col-sm-8">
              <label for="name" class="visually-hidden">Название токена</label>
              <input type="text" id="name" name="name" maxlength="50" required placeholder="Название токена, например: Postman"
                     class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}">
              <div class="invalid-feedback">@error('name') {{ $message }} @else Укажите название токена. @enderror</div>
            </div>
            <div class="col-sm-4">
              <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-key"></i> Создать токен
              </button>
            </div>
          </form>

          <h3 class="h6">Ваши активные токены</h3>
          @if ($tokens->isEmpty())
            <p class="text-muted mb-0">Токенов пока нет. Создайте первый.</p>
          @else
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead>
                  <tr><th>Название</th><th>Создан</th><th>Действует до</th><th></th></tr>
                </thead>
                <tbody>
                  @foreach ($tokens as $token)
                    <tr>
                      <td>{{ $token->name }}</td>
                      <td>{{ $token->created_at?->format('d.m.Y H:i') }}</td>
                      <td>{{ $token->expires_at?->format('d.m.Y') ?? '—' }}</td>
                      <td class="text-end">
                        <form action="{{ route('profile.tokens.destroy', $token->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Отозвать токен? Приложения с этим токеном потеряют доступ.')">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-outline-danger btn-sm">Отозвать</button>
                        </form>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      </div>
    </div>

    {{-- Как пользоваться API --}}
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-header"><h2 class="h5 mb-0">Как пользоваться API (Postman)</h2></div>
        <div class="card-body">
          <p class="mb-2">Базовый адрес: <code>{{ url('/api') }}</code></p>
          <p class="mb-2">В каждом запросе добавьте заголовки:</p>
          <pre class="bg-light border rounded p-2 small mb-3">Authorization: Bearer ВАШ_ТОКЕН
Accept: application/json</pre>
          <p class="text-muted small">В Postman: вкладка Authorization → тип «Bearer Token» → вставьте токен.</p>

          <div class="table-responsive">
            <table class="table table-sm">
              <thead><tr><th>Метод</th><th>Адрес</th><th>Что делает</th></tr></thead>
              <tbody>
                <tr><td>GET</td><td><code>/api/user</code></td><td>Владелец токена</td></tr>
                <tr><td>GET</td><td><code>/api/objects</code></td><td>Список объектов (<code>?page=</code>, <code>?per_page=</code>, <code>?user_id=</code>)</td></tr>
                <tr><td>GET</td><td><code>/api/objects/{id}</code></td><td>Один объект</td></tr>
                <tr><td>POST</td><td><code>/api/objects</code></td><td>Добавить объект (JSON или form-data с картинкой)</td></tr>
                <tr><td>PUT</td><td><code>/api/objects/{id}</code></td><td>Обновить объект (автор или администратор)</td></tr>
                <tr><td>GET</td><td><code>/api/comments</code></td><td>Список комментариев (<code>?object_id=</code>) с данными объекта</td></tr>
                <tr><td>GET</td><td><code>/api/objects/{id}/comments</code></td><td>Комментарии одного объекта</td></tr>
                <tr><td>GET</td><td><code>/api/comments/{id}</code></td><td>Один комментарий</td></tr>
                <tr><td>POST</td><td><code>/api/comments</code></td><td>Добавить комментарий: <code>messier_object_id</code>, <code>body</code></td></tr>
                <tr><td>PUT</td><td><code>/api/comments/{id}</code></td><td>Изменить текст комментария (автор или администратор)</td></tr>
              </tbody>
            </table>
          </div>

          <p class="small text-muted mb-0">
            В ответах поле <code>is_friend</code> равно <code>true</code>, если автор записи — ваш друг.
          </p>
        </div>
      </div>
    </div>
  </div>
@endsection
