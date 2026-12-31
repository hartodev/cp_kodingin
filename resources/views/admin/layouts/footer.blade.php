<footer class="rv-footer">
    <span>
        &copy; {{ date('Y') }} <strong>{{ \App\Support\Rinova::brand('name', 'RINOVA') }}</strong> - Panel Admin
    </span>
    <span>
        Masuk sebagai <strong>{{ auth()->user()->name }}</strong>
        &middot; {{ \App\Support\Rinova::wib(now(), 'd M Y H:i') }} WIB
    </span>
</footer>