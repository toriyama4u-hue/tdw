<x-guest-layout>
    <style>
        .prompt-wrap{
            display:flex; align-items:center; justify-content:center;
            min-height:60vh; padding:32px;
        }
        .prompt-card{
            width:100%; max-width:560px; background:#fff; border:1px solid rgba(0,0,0,.06);
            box-shadow:0 16px 30px rgba(2,6,23,.08); border-radius:16px; padding:28px 24px;
            text-align:center;
        }
        .prompt-title{
            font-size:26px; font-weight:800; letter-spacing:-0.01em; color:#0f172a; margin-bottom:8px;
        }
        .prompt-msg{
            color:#334155; font-size:14px; margin-bottom:18px;
        }
        .progress{
            height:8px; background:#eef2ff; border-radius:999px; overflow:hidden; position:relative;
        }
        .progress-bar{
            position:absolute; left:0; top:0; bottom:0; width:0%;
            background:linear-gradient(90deg,#6a11cb 0%, #4f46e5 100%); transition: width .3s ease;
        }
        .small{ font-size:12px; color:#64748b; margin-top:10px; }
    </style>

    @php
        $title = $title ?? 'Please wait...';
        $success = $success ?? 'Processing...';
        $redirectTo = $redirectTo ?? url('/');
        $pre = isset($preDelay) ? (int)$preDelay : 500;
        $post = isset($postDelay) ? (int)$postDelay : 1000;
        $total = max(300, $pre + $post);
    @endphp

    <div class="prompt-wrap">
        <div class="prompt-card">
            <div class="prompt-title">{{ $title }}</div>
            <div id="promptMsg" class="prompt-msg">Checking...</div>
            <div class="progress" aria-hidden="true">
                <div id="progressBar" class="progress-bar"></div>
            </div>
            <div class="small">You will be redirected shortly.</div>
        </div>
    </div>

    <div id="promptData"
         data-success="{{ $success }}"
         data-redirect-to="{{ $redirectTo }}"
         data-pre="{{ $pre }}"
         data-post="{{ $post }}"
         hidden></div>

    <script>
        (function(){
            var msg = document.getElementById('promptMsg');
            var bar = document.getElementById('progressBar');
            var metaEl = document.getElementById('promptData');
            var ds = metaEl ? metaEl.dataset : {};
            var success = (ds && ds.success) ? ds.success : 'Processing...';
            var redirectTo = (ds && ds.redirectTo) ? ds.redirectTo : '/';
            var pre = parseInt((ds && ds.pre) ? ds.pre : '500', 10) || 500;
            var post = parseInt((ds && ds.post) ? ds.post : '1000', 10) || 1000;
            var total = pre + post;

            // Phase 1: pre-check
            setTimeout(function(){
                msg.textContent = success;
                bar.style.width = '55%';
            }, Math.max(100, pre * 0.6));

            // Phase 2: complete and redirect
            setTimeout(function(){
                bar.style.width = '100%';
                // Use replace so the prompt doesn't remain in history
                window.location.replace(redirectTo);
            }, total);
        })();
    </script>
</x-guest-layout>