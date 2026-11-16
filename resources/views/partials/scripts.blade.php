<div class="toast {{ session('toast') ? '' : 'is-hidden' }}" role="status" aria-live="polite" data-toast>
  <svg aria-hidden="true"><use href="#i-check"/></svg><span data-toast-text>{{ session('toast') }}</span>
</div>
<script>
  window.Brainify = {
    routes: {
      post: @json(route('studio.post')),
      multi: @json(route('studio.multi')),
      refine: @json(route('studio.refine')),
    },
    platforms: @json(config('brainify.platforms')),
    providers: @json(config('brainify.providers')),
  };
</script>
<script src="{{ asset('js/brainify.js') }}?v=6" defer></script>
<script>
  if ('serviceWorker' in navigator && location.protocol === 'https:') {
    addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
  }
</script>
