<script>
window.DKLogoutConfig={url:@json(route('auth.logout')),token:@json(csrf_token())};
</script>
<script>{!! file_get_contents(resource_path('js/front/auth/logout.js')) !!}</script>
