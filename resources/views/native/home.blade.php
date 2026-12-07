{{--
    Parked until phase G. nativephp/mobile 4.5.2 only supports <webview> with
    inline HTML in its slot; the URL-based form from the v4 docs
    (<webview php url="/" fullscreen />) is not rendered by the Android shell,
    so this screen shows nothing on device. The app boots in WebView mode
    instead (NATIVEPHP_BOOT_MODE=web) with NATIVEPHP_START_URL=/mobile/dashboard.
--}}
<webview php url="/" fullscreen />
