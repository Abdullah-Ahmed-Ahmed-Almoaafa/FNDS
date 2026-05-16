<script setup>
import { router } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, nextTick } from 'vue';

// ---- تأثيرات الماوس والجزيئات ----
const mouseX = ref(0);
const mouseY = ref(0);
const cursorTrails = ref([]);
const canvasRef = ref(null);
const particles = [];
let animationFrameId;

function handleMouseMove(e) {
    mouseX.value = e.clientX;
    mouseY.value = e.clientY;
    cursorTrails.value.push({ x: e.clientX, y: e.clientY, time: Date.now() });
    if (cursorTrails.value.length > 15) cursorTrails.value.shift();
}

function initParticles() {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    particles.length = 0;
    const count = Math.floor((window.innerWidth * window.innerHeight) / 8000);
    for (let i = 0; i < count; i++) {
        particles.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height,
            vx: (Math.random() - 0.5) * 0.3,
            vy: (Math.random() - 0.5) * 0.3,
            radius: Math.random() * 2 + 0.5,
            color: `rgba(${Math.floor(Math.random()*100+155)}, ${Math.floor(Math.random()*100+155)}, 255, ${Math.random()*0.5+0.1})`,
        });
    }

    function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        particles.forEach((p, i) => {
            p.x += p.vx;
            p.y += p.vy;
            if (p.x < 0 || p.x > canvas.width) p.vx *= -1;
            if (p.y < 0 || p.y > canvas.height) p.vy *= -1;

            const dx = mouseX.value - p.x;
            const dy = mouseY.value - p.y;
            const dist = Math.sqrt(dx * dx + dy * dy);
            if (dist < 100) {
                p.x -= dx * 0.02;
                p.y -= dy * 0.02;
            }

            ctx.beginPath();
            ctx.arc(p.x, p.y, p.radius, 0, Math.PI * 2);
            ctx.fillStyle = p.color;
            ctx.fill();

            for (let j = i + 1; j < particles.length; j++) {
                const p2 = particles[j];
                const dx2 = p.x - p2.x;
                const dy2 = p.y - p2.y;
                const dist2 = Math.sqrt(dx2 * dx2 + dy2 * dy2);
                if (dist2 < 70) {
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(p2.x, p2.y);
                    ctx.strokeStyle = `rgba(129, 140, 248, ${0.2 * (1 - dist2 / 70)})`;
                    ctx.stroke();
                }
            }
        });
        animationFrameId = requestAnimationFrame(draw);
    }
    draw();
}

// ---- كشف العناصر ----
const revealObserver = ref(null);
function observeReveal() {
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) entry.target.classList.add('revealed');
        });
    }, { threshold: 0.2 });
    document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
    revealObserver.value = observer;
}

onMounted(() => {
    window.addEventListener('mousemove', handleMouseMove);
    window.addEventListener('resize', initParticles);
    nextTick(() => {
        initParticles();
        observeReveal();
    });
});

onUnmounted(() => {
    window.removeEventListener('mousemove', handleMouseMove);
    window.removeEventListener('resize', initParticles);
    if (revealObserver.value) revealObserver.value.disconnect();
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
});
</script>

<template>
    <Head title="FNDS - لوحة البداية" />

    <!-- مؤشر مخصص -->
    <div class="custom-cursor hidden md:block" :style="{ left: mouseX + 'px', top: mouseY + 'px' }">
        <div class="cursor-dot"></div>
        <svg class="cursor-ring" width="40" height="40" viewBox="0 0 40 40">
            <circle cx="20" cy="20" r="18" fill="none" stroke="white" stroke-width="1" stroke-dasharray="80" stroke-dashoffset="80" opacity="0.4" />
        </svg>
    </div>
    <!-- ذيل المؤشر -->
    <div v-for="(trail, i) in cursorTrails" :key="i" class="cursor-trail" :style="{ left: trail.x + 'px', top: trail.y + 'px', opacity: 0.25 - i * 0.015, transform: `scale(${1 - i * 0.04})` }"></div>
    <!-- ضوء يتبع الماوس -->
    <div class="mouse-glow" :style="{ left: mouseX + 'px', top: mouseY + 'px' }"></div>

    <!-- Canvas للجزيئات -->
    <canvas ref="canvasRef" class="fixed inset-0 z-0 pointer-events-none"></canvas>

    <!-- الخلفية الزخرفية -->
    <div class="fixed inset-0 pointer-events-none z-[1] overflow-hidden">
        <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 30% 40%, rgba(255,255,255,0.12) 1px, transparent 1px); background-size: 50px 50px;"></div>
        <div class="absolute top-[-15%] right-[-10%] w-[600px] h-[600px] bg-blue-600/8 rounded-full blur-[120px] floating-sphere" style="--delay:0s;"></div>
        <div class="absolute bottom-[-10%] left-[-5%] w-[500px] h-[500px] bg-purple-600/8 rounded-full blur-[100px] floating-sphere" style="--delay:3s;"></div>
        <div class="absolute top-[40%] left-[30%] w-[300px] h-[300px] bg-cyan-500/5 rounded-full blur-[80px] floating-sphere" style="--delay:6s;"></div>
    </div>

    <!-- المحتوى الرئيسي -->
    <div class="min-h-screen flex flex-col items-center justify-center p-6 relative z-10 bg-[#07080f]" dir="rtl">
        
        <!-- الشعار -->
        <div class="mb-8 reveal" data-reveal="up">
            <div class="relative w-24 h-24 mx-auto flex items-center justify-center">
                <div class="absolute inset-0 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl rotate-6 opacity-80 shadow-lg shadow-blue-500/20"></div>
                <div class="absolute inset-0 bg-gradient-to-br from-blue-400 to-purple-500 rounded-2xl flex items-center justify-center">
                    <img src="/images/fnds-logo.png" alt="FNDS" class="w-14 h-14 rounded-xl" />
                </div>
            </div>
        </div>

        <!-- العنوان والوصف -->
        <div class="text-center mb-12 reveal" data-reveal="up" style="transition-delay: 0.15s;">
            <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
                <span class="bg-gradient-to-l from-blue-400 to-purple-400 bg-clip-text text-transparent">FNDS</span>
            </h1>
            <p class="text-gray-400 text-lg max-w-xl mx-auto leading-relaxed">
                نظام كشف الأخبار الزائفة. أدخل خبراً وسنساعدك في التحقق من مصداقيته عبر مصادر موثوقة عالمياً.
            </p>
        </div>

        <!-- بطاقات الاختيار -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 w-full max-w-4xl">
            <!-- بطاقة: تحقق من خبر عاجل -->
            <button
                @click="router.post(route('chats.store'))"
                class="feature-card tilt-card reveal group relative p-6 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-blue-500/20 transition-all duration-500 hover:bg-white/[0.04] text-right w-full"
                data-reveal="up" style="transition-delay: 0.3s;"
            >
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-b from-blue-600/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
                <div class="relative flex flex-col h-full">
                    <div class="w-12 h-12 rounded-xl bg-blue-500/10 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-6 h-6 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    </div>
                    <h3 class="text-white font-semibold text-lg mb-2 group-hover:text-blue-300 transition-colors">تحقق من خبر عاجل</h3>
                    <p class="text-gray-500 text-sm mt-auto">أدخل نص الخبر لتحليله فوراً</p>
                </div>
            </button>

            <!-- بطاقة: تحليل دفعة (CSV) -->
            <button
                @click="router.visit(route('batch.search'))"
                class="feature-card tilt-card reveal group relative p-6 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-purple-500/20 transition-all duration-500 hover:bg-white/[0.04] text-right w-full"
                data-reveal="up" style="transition-delay: 0.45s;"
            >
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-b from-purple-600/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
                <div class="relative flex flex-col h-full">
                    <div class="w-12 h-12 rounded-xl bg-purple-500/10 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-6 h-6 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <h3 class="text-white font-semibold text-lg mb-2 group-hover:text-purple-300 transition-colors">تحليل دفعة (CSV)</h3>
                    <p class="text-gray-500 text-sm mt-auto">ارفع ملف CSV وابحث عن خبر</p>
                </div>
            </button>

            <!-- بطاقة: المحلل المحلي -->
            <button
                @click="router.visit(route('local-model.index'))"
                class="feature-card tilt-card reveal group relative p-6 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-emerald-500/20 transition-all duration-500 hover:bg-white/[0.04] text-right w-full"
                data-reveal="up" style="transition-delay: 0.6s;"
            >
                <div class="absolute inset-0 rounded-2xl bg-gradient-to-b from-emerald-600/5 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500 pointer-events-none"></div>
                <div class="relative flex flex-col h-full">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                        <svg class="w-6 h-6 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.5 6a7.5 7.5 0 107.5 7.5h-7.5V6z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M13.5 10.5H21A7.5 7.5 0 0013.5 3v7.5z"/></svg>
                    </div>
                    <h3 class="text-white font-semibold text-lg mb-2 group-hover:text-emerald-300 transition-colors">المحلل المحلي</h3>
                    <p class="text-gray-500 text-sm mt-auto">تحليل مباشر باستخدام AraBERT</p>
                </div>
            </button>
        </div>

        <!-- تذييل -->
        <p class="mt-12 text-xs text-gray-600 reveal" data-reveal="up" style="transition-delay: 0.75s;">
            © 2026 FNDS. جميع الحقوق محفوظة.
        </p>
    </div>
</template>

<style>
/* ===== تأثيرات عالمية (مطابقة للصفحة الرئيسية) ===== */
/* مؤشر مخصص */
.custom-cursor { position: fixed; z-index: 1000; pointer-events: none; mix-blend-mode: difference; }
.cursor-dot { width: 6px; height: 6px; background: white; border-radius: 50%; margin-left: -3px; margin-top: -3px; }
.cursor-ring { position: absolute; top: -20px; left: -20px; animation: spin 4s linear infinite; }
@keyframes spin { 100% { transform: rotate(360deg); } }
.cursor-trail { position: fixed; width: 4px; height: 4px; background: #818cf8; border-radius: 50%; pointer-events: none; z-index: 999; }

/* ضوء الماوس */
.mouse-glow { position: fixed; width: 400px; height: 400px; border-radius: 50%; background: radial-gradient(circle, rgba(59,130,246,0.08) 0%, transparent 70%); transform: translate(-50%, -50%); pointer-events: none; z-index: 0; }

/* دوائر عائمة */
.floating-sphere { animation: float-sphere 20s ease-in-out infinite; animation-delay: var(--delay, 0s); }
@keyframes float-sphere {
    0%, 100% { transform: translate(0, 0) scale(1); }
    25% { transform: translate(-40px, 30px) scale(1.1); }
    50% { transform: translate(20px, -40px) scale(0.9); }
    75% { transform: translate(-15px, -15px) scale(1.05); }
}

/* كشف التمرير */
.reveal { opacity: 0; }
.reveal[data-reveal="up"] { transform: translateY(30px); }
.reveal.revealed {
    opacity: 1;
    transform: translate(0, 0);
    transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1), transform 0.8s cubic-bezier(0.16, 1, 0.3, 1);
}

/* بطاقات المميزات */
.feature-card {
    transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}
.feature-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px -10px rgba(0,0,0,0.5);
}

/* Tilt effect */
.tilt-card { transition: transform 0.2s ease; }
.tilt-card:hover { transform: perspective(500px) rotateX(2deg) rotateY(-2deg) scale(1.02); }

/* شريط التمرير */
::-webkit-scrollbar { width: 6px; }
::-webkit-scrollbar-track { background: #07080f; }
::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 3px; }
::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.2); }
</style>