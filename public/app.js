(function(){
    function toast(msg, timeout=2600){
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.style.display = 'block';
        clearTimeout(t._dismiss);
        t._dismiss = setTimeout(()=> t.style.display = 'none', timeout);
    }

    document.querySelectorAll('[data-action="clear-encode"]').forEach(btn=>{
        btn.addEventListener('click', ()=> {
            document.getElementById('text').value = '';
            document.getElementById('password').value = '';
            document.getElementById('confirm').value = '';
            toast('Encode form cleared');
        });
    });
    document.querySelectorAll('[data-action="clear-decode"]').forEach(btn=>{
        btn.addEventListener('click', ()=> {
            document.getElementById('bitweave').value = '';
            document.getElementById('password_decode').value = '';
            toast('Decode form cleared');
        });
    });

    const copyBtn = document.getElementById('copyBtn');
    if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
            const resultBox = document.getElementById('resultBox');
            if (!resultBox) return;
            const text = resultBox.innerText;
            try {
                await navigator.clipboard.writeText(text);
                toast('Copied to clipboard');
            } catch (e) {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                toast('Copied (fallback)');
            }
        });
    }

    // Client-side download with binary BOM for maximum compatibility (Windows Notepad)
    const downloadBtn = document.getElementById('downloadBtn');
    if (downloadBtn) {
        downloadBtn.addEventListener('click', () => {
            const resultBox = document.getElementById('resultBox');
            if (!resultBox) return;
            const text = resultBox.innerText;
            // BOM bytes
            const bom = new Uint8Array([0xEF, 0xBB, 0xBF]);
            const encoder = new TextEncoder(); // UTF-8
            const encoded = encoder.encode(text);
            const blob = new Blob([bom, encoded], { type: 'text/plain;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'spectral-bitweave.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            toast('Download started');
        });
    }

    // Simple front-end checks to reduce round-trips
    document.querySelectorAll('form').forEach(form=>{
        form.addEventListener('submit', (ev)=>{
            const csrf = form.querySelector('input[name="csrf_token"]');
            if (!csrf || !csrf.value) {
                ev.preventDefault();
                toast('Form token missing; reload page.');
                return;
            }
            const action = form.querySelector('input[name="action"]').value;
            if (action === 'encode') {
                const pw = form.querySelector('input[name="password"]');
                const confirm = form.querySelector('input[name="confirm"]');
                if (pw && pw.value.length > 0 && pw.value.length < 12) {
                    ev.preventDefault();
                    toast('Password must be at least 12 characters');
                    return;
                }
                if (pw && confirm && pw.value !== confirm.value) {
                    ev.preventDefault();
                    toast('Passwords do not match');
                    return;
                }
            }
        }, {capture:false});
    });

})();
