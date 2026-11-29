<form action="{{ url('/logout') }}" method="post" data-api-form class="logout-form">
    @csrf
    <button type="submit" class="button outline" data-text-ar="خروج" data-text-en="Logout">خروج</button>
    <p role="status" aria-live="polite"></p>
</form>
