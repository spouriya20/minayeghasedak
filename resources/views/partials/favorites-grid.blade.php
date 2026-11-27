{{--
    کارت‌های علاقه‌مندی + حالت خالی + پیام کوتاه + اسکریپت حذف.
    هم در صفحه‌ی عمومی علاقه‌مندی‌ها (favorites.blade.php) و هم در پنل کاربری (panel-favorite.blade.php) استفاده می‌شود.
    ورودی: $products
    صفحه‌ی بیرونی باید عنصرهای #fav-subtitle و #fav-count (شمارنده) را داشته باشد؛ #fav-guest-note اختیاری است.
--}}
<!-- کارت‌ها: همان پارشیال کارت فروشگاه -->
            <div class="fav-grid" id="fav-grid">
                @foreach ($products as $product)
                    @include('partials.shop-product-card', ['product' => $product, 'imgIndex' => $loop->index])
                @endforeach
            </div>
 
            <!-- حالت خالی -->
            <div class="fav-empty" id="fav-empty" @if ($products->isNotEmpty()) hidden @endif>
                <div class="fav-empty-art">
                    <i class="ri-heart-3-line"></i>
                </div>
                <h2 class="fav-empty-title">هنوز اثری را نشان نکرده‌اید</h2>
                <p class="fav-empty-text">
                    روی قلب هر اثر بزنید تا اینجا نگه داشته شود و بعداً راحت‌تر به آن برگردید.
                </p>
                <a href="{{ route('shop') }}" class="fav-empty-btn">مشاهده‌ی فروشگاه</a>
            </div>
 
 
    <div class="fav-toast" id="fav-toast" role="status" aria-live="polite"></div>
 
    <script>
    document.addEventListener('DOMContentLoaded', function () {
 
        var csrfToken = '{{ csrf_token() }}';
        var grid = document.getElementById('fav-grid');
        var emptyBox = document.getElementById('fav-empty');
        var countEl = document.getElementById('fav-count');
        var subtitle = document.getElementById('fav-subtitle');
        var guestNote = document.getElementById('fav-guest-note');
        var toastEl = document.getElementById('fav-toast');
        var toastTimer = null;
 
        if (!grid) return;
 
        function showToast(message) {
            if (!toastEl) return;
            toastEl.textContent = message;
            toastEl.classList.add('is-visible');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toastEl.classList.remove('is-visible'); }, 2400);
        }
 
        function updateHeaderBadge(count) {
            document.querySelectorAll('.favorite-count-number').forEach(function (el) {
                el.textContent = count;
                el.style.display = count > 0 ? '' : 'none';
            });
        }
 
        // بعد از هر حذف: شمارنده‌ی بالای صفحه را به‌روز می‌کنیم و اگر چیزی نمانده، حالت خالی را نشان می‌دهیم
        function refreshState() {
            var remaining = grid.querySelectorAll('.shop-product-card').length;
            if (countEl) countEl.textContent = remaining;
 
            if (remaining === 0) {
                if (subtitle) subtitle.hidden = true;
                if (guestNote) guestNote.hidden = true;
                if (emptyBox) emptyBox.hidden = false;
            }
        }
 
        function removeItem(btn) {
            if (btn.disabled) return;
            btn.disabled = true;
 
            var card = btn.closest('.shop-product-card');
 
            fetch('/favorite/' + btn.dataset.productId, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            })
            .then(function (res) {
                if (!res.ok) throw new Error('request failed');
                return res.json();
            })
            .then(function (data) {
                updateHeaderBadge(data.count);
                card.classList.add('is-removing');
                setTimeout(function () {
                    card.remove();
                    refreshState();
                }, 300);
            })
            .catch(function () {
                btn.disabled = false;
                showToast('حذف انجام نشد؛ دوباره تلاش کنید');
            });
        }
 
        // سبد خرید هنوز واقعی نیست (مثل بقیه‌ی سایت): فقط یک تأیید کوتاه روی دکمه
        function flashAdded(btn) {
            var icon = btn.querySelector('i');
            if (!icon || btn.dataset.flashing) return;
 
            btn.dataset.flashing = '1';
            var original = icon.className;
            icon.className = 'ri-check-line';
 
            setTimeout(function () {
                icon.className = original;
                delete btn.dataset.flashing;
            }, 1600);
        }
 
        // رویدادها روی خود گرید (event delegation) تا برای همه‌ی کارت‌ها کار کنند
        grid.addEventListener('click', function (e) {
            var favBtn = e.target.closest('.favorite-toggle-btn');
            if (favBtn) {
                removeItem(favBtn);
                return;
            }
 
            var cartBtn = e.target.closest('.spc-cart-btn');
            if (cartBtn && !cartBtn.disabled) {
                flashAdded(cartBtn);
            }
        });
 
        // عکس دوم (هاور) فقط با اولین هاور دانلود می‌شود
        grid.addEventListener('mouseover', function (e) {
            var wrap = e.target.closest('.shop-product-card-image-wrap');
            if (!wrap) return;
 
            var img = wrap.querySelector('.shop-product-card-image-secondary');
            if (img && !img.getAttribute('src') && img.dataset.src) {
                img.src = img.dataset.src;
            }
        });
    });
    </script>
 