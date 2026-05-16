<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, watch, nextTick, reactive } from 'vue';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
});

const scrollY = ref(0);
const isMenuOpen = ref(false);
const activeSection = ref('hero');
const isVisible = ref(false);
const scrollProgress = ref(0);
const mouseX = ref(0);
const mouseY = ref(0);
const cursorTrails = ref([]);

// ---- تأثيرات الكتابة ----
const demoTexts = [
    'جاري فحص الخبر عبر TheNewsApi و NewsApi و MediaStack...',
    'التحليل المحلي متاح للتأكيد الفوري...',
    'تقييم الموثوقية... 88%',
];
const demoLine1 = ref('');
const demoLine2 = ref('');
const demoLine3 = ref('');
const line1Done = ref(false);
const line2Done = ref(false);

let typingInterval;

function typeText(text, targetRef, speed = 50, onComplete) {
    let i = 0;
    targetRef.value = '';
    const interval = setInterval(() => {
        targetRef.value += text.charAt(i);
        i++;
        if (i >= text.length) {
            clearInterval(interval);
            if (onComplete) onComplete();
        }
    }, speed);
    return interval;
}

function startTypingSequence() {
    if (typingInterval) clearInterval(typingInterval);
    line1Done.value = false;
    line2Done.value = false;
    demoLine1.value = '';
    demoLine2.value = '';
    demoLine3.value = '';
    const t1 = typeText(demoTexts[0], demoLine1, 40, () => {
        line1Done.value = true;
        setTimeout(() => {
            typeText(demoTexts[1], demoLine2, 40, () => {
                line2Done.value = true;
                setTimeout(() => {
                    typeText(demoTexts[2], demoLine3, 40);
                }, 300);
            });
        }, 500);
    });
    typingInterval = t1;
}

// ---- جزيئات Canvas ----
const canvasRef = ref(null);
const particles = [];
let animationFrameId;

function initParticles() {
    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    particles.length = 0;
    const count = Math.floor(window.innerWidth / 10);
    for (let i = 0; i < count; i++) {
        particles.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height,
            vx: (Math.random() - 0.5) * 0.5,
            vy: (Math.random() - 0.5) * 0.5,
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

            // تفاعل مع الماوس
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

            // خطوط بين الجسيمات القريبة
            for (let j = i + 1; j < particles.length; j++) {
                const p2 = particles[j];
                const dx2 = p.x - p2.x;
                const dy2 = p.y - p2.y;
                const dist2 = Math.sqrt(dx2 * dx2 + dy2 * dy2);
                if (dist2 < 70) {
                    ctx.beginPath();
                    ctx.moveTo(p.x, p.y);
                    ctx.lineTo(p2.x, p2.y);
                    ctx.strokeStyle = `rgba(100, 150, 255, ${0.2 * (1 - dist2 / 70)})`;
                    ctx.stroke();
                }
            }
        });
        animationFrameId = requestAnimationFrame(draw);
    }
    draw();
}

// ---- تتبع الماوس للمؤشر المخصص والإضاءة ----
function handleMouseMove(e) {
    mouseX.value = e.clientX;
    mouseY.value = e.clientY;

    // ذيل المؤشر
    cursorTrails.value.push({ x: e.clientX, y: e.clientY, time: Date.now() });
    if (cursorTrails.value.length > 15) cursorTrails.value.shift();
}

// ---- كشف التمرير وعناصر Reveal ----
const revealElements = ref([]);

function observeReveal() {
    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    // تشغيل العدادات عند الرؤية
                    const counters = entry.target.querySelectorAll('.countup');
                    counters.forEach(c => startCountUp(c));
                }
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -50px 0px' }
    );
    document.querySelectorAll('.reveal').forEach((el) => observer.observe(el));
    revealElements.value = observer;
}

// ---- عدادات رقمية ----
function startCountUp(el) {
    const target = parseFloat(el.dataset.target);
    const suffix = el.dataset.suffix || '';
    const prefix = el.dataset.prefix || '';
    const decimals = parseInt(el.dataset.decimals || '0');
    const duration = 2000;
    const start = performance.now();
    function step(timestamp) {
        const progress = Math.min((timestamp - start) / duration, 1);
        const current = progress * target;
        el.textContent = prefix + current.toFixed(decimals) + suffix;
        if (progress < 1) requestAnimationFrame(step);
        else el.textContent = prefix + target.toFixed(decimals) + suffix;
    }
    requestAnimationFrame(step);
}

// ---- Parallax للعناصر الخلفية ----
function handleParallax() {
    const elements = document.querySelectorAll('.parallax-slow, .parallax-medium, .parallax-fast');
    elements.forEach(el => {
        const speed = parseFloat(el.dataset.speed || 0.2);
        const rect = el.getBoundingClientRect();
        const centerY = rect.top + rect.height / 2;
        const offset = (centerY - window.innerHeight / 2) * speed;
        el.style.transform = `translateY(${offset}px)`;
    });
}

// ---- عام ----
function updateScrollProgress() {
    const scrollTop = window.scrollY;
    const docHeight = document.documentElement.scrollHeight - window.innerHeight;
    scrollProgress.value = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
}

function handleScroll() {
    scrollY.value = window.scrollY;
    const sections = ['hero', 'features', 'how-it-works', 'stats', 'cta'];
    for (const id of sections) {
        const el = document.getElementById(id);
        if (el) {
            const rect = el.getBoundingClientRect();
            if (rect.top <= 200 && rect.bottom >= 200) {
                activeSection.value = id;
                break;
            }
        }
    }
    updateScrollProgress();
    handleParallax();
}

function scrollTo(id) {
    const el = document.getElementById(id);
    if (el) {
        el.scrollIntoView({ behavior: 'smooth' });
        isMenuOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
    window.addEventListener('mousemove', handleMouseMove);
    window.addEventListener('resize', initParticles);
    setTimeout(() => {
        isVisible.value = true;
        startTypingSequence();
        initParticles();
    }, 100);
    nextTick(() => observeReveal());
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    window.removeEventListener('mousemove', handleMouseMove);
    window.removeEventListener('resize', initParticles);
    if (revealElements.value) revealElements.value.disconnect();
    if (typingInterval) clearInterval(typingInterval);
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
});
</script>

<template>
    <Head title="FNDS - نظام كشف الأخبار الزائفة بالذكاء الاصطناعي" />

    <!-- مؤشر مخصص -->
    <div class="custom-cursor hidden md:block" :style="{ left: mouseX + 'px', top: mouseY + 'px' }">
        <div class="cursor-dot"></div>
        <svg class="cursor-ring" width="40" height="40" viewBox="0 0 40 40">
            <circle cx="20" cy="20" r="18" fill="none" stroke="white" stroke-width="1" stroke-dasharray="80" stroke-dashoffset="80" opacity="0.5" />
        </svg>
    </div>
    <!-- ذيل المؤشر -->
    <div v-for="(trail, i) in cursorTrails" :key="i" class="cursor-trail" :style="{ left: trail.x + 'px', top: trail.y + 'px', opacity: 0.3 - i * 0.02, transform: `scale(${1 - i * 0.05})` }"></div>

    <!-- ضوء يتبع الماوس -->
    <div class="mouse-glow" :style="{ left: mouseX + 'px', top: mouseY + 'px' }"></div>

    <!-- Canvas للجزيئات -->
    <canvas ref="canvasRef" class="fixed inset-0 z-0 pointer-events-none"></canvas>

    <div class="min-h-screen bg-[#07080f] text-white font-sans overflow-x-hidden" dir="rtl">

        <!-- شريط تقدم التمرير -->
        <div class="fixed top-0 left-0 right-0 h-[3px] z-[60] bg-transparent">
            <div class="h-full bg-gradient-to-l from-blue-500 via-purple-500 to-cyan-500 transition-all duration-75 shadow-[0_0_10px_rgba(59,130,246,0.7)]" :style="{ width: scrollProgress + '%' }"></div>
        </div>

        <!-- ===== الخلفية (بدون الجزيئات لأنها في Canvas) ===== -->
        <div class="fixed inset-0 pointer-events-none z-[1] overflow-hidden">
            <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(circle at 20% 30%, rgba(255,255,255,0.1) 1px, transparent 1px); background-size: 50px 50px;"></div>
            <!-- أشكال Parallax -->
            <div class="absolute top-1/4 right-[10%] w-64 h-64 border border-blue-500/10 rounded-full parallax-slow" data-speed="-0.1"></div>
            <div class="absolute bottom-1/3 left-[5%] w-80 h-80 border border-purple-500/10 rotate-45 parallax-medium" data-speed="0.15"></div>
        </div>

        <!-- ===== شريط التنقل ===== -->
        <nav class="fixed top-0 left-0 right-0 z-50 transition-all duration-500" :class="scrollY > 50 ? 'bg-[#07080f]/80 backdrop-blur-xl border-b border-white/5 shadow-2xl shadow-black/20' : 'bg-transparent'">
            <!-- نفس الهيكل السابق مع تحسينات hover -->
            <div class="max-w-7xl mx-auto px-6 lg:px-8">
                <div class="flex items-center justify-between h-20">
                    <div class="flex items-center gap-3 group cursor-pointer">
                        <div class="relative w-10 h-10 flex items-center justify-center">
                            <div class="absolute inset-0 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg rotate-6 group-hover:rotate-12 transition-transform duration-300 opacity-80"></div>
                            <div class="absolute inset-0 bg-gradient-to-br from-blue-400 to-purple-500 rounded-lg flex items-center justify-center">
                                <img src="/images/fnds-logo.png" alt="FNDS" class="w-7 h-7 rounded-lg" />
                            </div>
                        </div>
                        <div>
                            <span class="text-xl font-bold tracking-wide bg-gradient-to-l from-blue-400 to-purple-400 bg-clip-text text-transparent">FNDS</span>
                            <span class="block text-[10px] text-gray-500 tracking-widest -mt-1">FAKE NEWS DETECTION</span>
                        </div>
                    </div>

                    <div class="hidden md:flex items-center gap-1">
                        <button v-for="item in [
                            { id: 'hero', label: 'الرئيسية' },
                            { id: 'features', label: 'المميزات' },
                            { id: 'how-it-works', label: 'كيف يعمل' },
                            { id: 'stats', label: 'الإحصائيات' },
                        ]" :key="item.id"
                            @click="scrollTo(item.id)"
                            class="px-4 py-2 rounded-lg text-sm transition-all duration-300 relative group"
                            :class="activeSection === item.id ? 'text-white bg-white/10' : 'text-gray-400 hover:text-white'">
                            {{ item.label }}
                            <span v-if="activeSection === item.id" class="absolute bottom-0 left-1/2 -translate-x-1/2 w-6 h-0.5 bg-blue-500 rounded-full"></span>
                        </button>
                    </div>

                    <div class="hidden md:flex items-center gap-3">
                        <Link v-if="canLogin" :href="route('login')" class="px-5 py-2.5 text-sm text-gray-300 hover:text-white border border-white/10 hover:border-white/20 rounded-xl transition-all duration-300 hover:bg-white/5">تسجيل الدخول</Link>
                        <Link v-if="canRegister" :href="route('register')" class="px-5 py-2.5 text-sm text-white bg-gradient-to-l from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 rounded-xl transition-all duration-300 shadow-lg shadow-blue-600/20 hover:shadow-blue-500/30 hover:-translate-y-0.5">ابدأ الآن</Link>
                    </div>

                    <button @click="isMenuOpen = !isMenuOpen" class="md:hidden p-2 text-gray-400 hover:text-white transition-colors">
                        <svg v-if="!isMenuOpen" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        <svg v-else class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </div>
            <!-- القائمة المتنقلة (اختصار) -->
            <transition name="slide">
                <div v-if="isMenuOpen" class="md:hidden bg-[#0c0d14]/98 backdrop-blur-xl border-t border-white/5">
                    <div class="px-6 py-4 space-y-1">
                        <button v-for="item in [
                            { id: 'hero', label: 'الرئيسية' }, { id: 'features', label: 'المميزات' }, { id: 'how-it-works', label: 'كيف يعمل' }, { id: 'stats', label: 'الإحصائيات' },
                        ]" :key="item.id" @click="scrollTo(item.id)" class="block w-full text-right px-4 py-3 rounded-lg text-gray-400 hover:text-white hover:bg-white/5 transition-all">{{ item.label }}</button>
                        <div class="pt-3 border-t border-white/5 space-y-2">
                            <Link v-if="canLogin" :href="route('login')" class="block text-center px-4 py-3 text-gray-300 border border-white/10 rounded-xl hover:bg-white/5 transition-all">تسجيل الدخول</Link>
                            <Link v-if="canRegister" :href="route('register')" class="block text-center px-4 py-3 text-white bg-gradient-to-l from-blue-600 to-purple-600 rounded-xl">ابدأ الآن</Link>
                        </div>
                    </div>
                </div>
            </transition>
        </nav>

        <!-- ===== Hero (مع تأثير Glitch على العنوان) ===== -->
        <section id="hero" class="relative z-10 min-h-screen flex items-center justify-center px-6 pt-20">
            <div class="max-w-5xl mx-auto text-center" :class="isVisible ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-8'" style="transition: all 1s cubic-bezier(0.16, 1, 0.3, 1);">
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/5 border border-white/10 mb-8 backdrop-blur-sm">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span class="text-sm text-gray-300">مدعوم بالذكاء الاصطناعي وتحليل المصادر</span>
                </div>

                <h1 class="text-4xl sm:text-5xl md:text-7xl font-bold leading-tight mb-6 reveal" data-reveal="up">
                    <span class="block text-white">اكشف حقيقة</span>
                    <span class="block bg-gradient-to-l from-blue-400 via-purple-400 to-cyan-400 bg-clip-text text-transparent mt-2 glitch-text">الأخبار الزائفة</span>
                </h1>

                <p class="text-lg md:text-xl text-gray-400 max-w-2xl mx-auto mb-10 leading-relaxed reveal" data-reveal="up" style="transition-delay: 0.2s;">
                    حل شامل يجمع بين تحليل المصادر العالمية ونماذج الذكاء الاصطناعي المحلية لفحص الأخبار العاجلة والدفعات.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 mb-16 reveal" data-reveal="up" style="transition-delay: 0.4s;">
                    <Link v-if="canRegister" :href="route('register')" class="group relative px-8 py-4 text-base font-semibold text-white bg-gradient-to-l from-blue-600 to-purple-600 rounded-2xl transition-all duration-300 shadow-2xl shadow-blue-600/25 hover:shadow-blue-500/40 hover:-translate-y-1 overflow-hidden">
                        <span class="relative z-10 flex items-center gap-2">ابدأ الكشف الآن <svg class="w-5 h-5 rotate-180 group-hover:-translate-x-1 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg></span>
                        <div class="absolute inset-0 bg-gradient-to-l from-blue-500 to-purple-500 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                    </Link>
                    <button @click="scrollTo('how-it-works')" class="px-8 py-4 text-base font-semibold text-gray-300 hover:text-white border border-white/10 hover:border-white/20 rounded-2xl transition-all duration-300 hover:bg-white/5">كيف يعمل النظام؟</button>
                </div>

                <!-- بطاقة تجريبية مع Tilt -->
                <div class="relative max-w-2xl mx-auto reveal tilt-card" data-reveal="up" style="transition-delay: 0.6s;">
                    <div class="absolute -inset-1 bg-gradient-to-l from-blue-600/20 via-purple-600/20 to-cyan-600/20 rounded-2xl blur-xl"></div>
                    <div class="relative bg-[#0e1018]/80 backdrop-blur-xl border border-white/10 rounded-2xl p-6 md:p-8" id="demo-card">
                        <!-- نفس محتوى البطاقة السابقة مع تأثير الكتابة -->
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-3">
                                <div class="flex gap-1.5">
                                    <div class="w-3 h-3 rounded-full bg-red-500/80"></div>
                                    <div class="w-3 h-3 rounded-full bg-yellow-500/80"></div>
                                    <div class="w-3 h-3 rounded-full bg-green-500/80"></div>
                                </div>
                                <span class="text-xs text-gray-500 font-mono">FNDS Analyzer v3.0</span>
                            </div>
                            <div class="flex items-center gap-2 text-xs text-emerald-400">
                                <span class="relative flex h-1.5 w-1.5"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-emerald-500"></span></span>
                                متصل
                            </div>
                        </div>

                        <div class="space-y-4">
                            <div class="flex items-start gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/5">
                                <div class="mt-0.5 w-8 h-8 rounded-lg bg-blue-500/10 flex items-center justify-center flex-shrink-0"><svg class="w-4 h-4 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg></div>
                                <div class="flex-1 min-w-0"><p class="text-xs text-gray-500 mb-1">تحليل متعدد المصادر</p><p class="text-sm text-gray-300 font-mono">{{ demoLine1 }}<span v-if="!line1Done" class="animate-pulse">|</span></p></div>
                                <span class="text-xs text-emerald-400 bg-emerald-400/10 px-2 py-1 rounded-md">92%</span>
                            </div>
                            <div class="flex items-start gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/5">
                                <div class="mt-0.5 w-8 h-8 rounded-lg bg-purple-500/10 flex items-center justify-center flex-shrink-0"><svg class="w-4 h-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg></div>
                                <div class="flex-1 min-w-0"><p class="text-xs text-gray-500 mb-1">نموذج AraBERT المحلي</p><p class="text-sm text-gray-300 font-mono">{{ demoLine2 }}<span v-if="line1Done && !line2Done" class="animate-pulse">|</span></p></div>
                                <span class="text-xs text-amber-400 bg-amber-400/10 px-2 py-1 rounded-md">جاهز</span>
                            </div>
                            <div class="flex items-start gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/5">
                                <div class="mt-0.5 w-8 h-8 rounded-lg bg-cyan-500/10 flex items-center justify-center flex-shrink-0"><svg class="w-4 h-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></div>
                                <div class="flex-1 min-w-0"><p class="text-xs text-gray-500 mb-1">تقييم الموثوقية</p><p class="text-sm text-gray-300 font-mono mb-2">{{ demoLine3 }}<span v-if="line2Done && demoLine3.length < demoTexts[2].length" class="animate-pulse">|</span></p>
                                    <div class="flex items-center gap-3"><div class="flex-1 h-2 bg-white/5 rounded-full overflow-hidden"><div class="h-full bg-gradient-to-l from-emerald-500 to-cyan-500 rounded-full transition-all duration-1000" :class="line2Done ? 'w-[88%]' : 'w-0'"></div></div><span class="text-xs text-emerald-400 font-mono">88%</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 flex items-center gap-3 p-3 rounded-xl bg-white/[0.02] border border-white/5">
                            <svg class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                            <span class="text-sm text-gray-600">اكتب خبراً أو ارفع ملف CSV للتحليل...</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== قسم المميزات مع Tilt ===== -->
        <section id="features" class="relative z-10 py-24 md:py-32 px-6">
            <div class="max-w-7xl mx-auto">
                <div class="text-center mb-16 md:mb-20 reveal" data-reveal="up">
                    <span class="inline-block text-sm font-semibold text-blue-400 tracking-widest uppercase mb-4">المميزات</span>
                    <h2 class="text-3xl md:text-5xl font-bold text-white mb-4">منصة متكاملة لكشف الأخبار الزائفة</h2>
                    <p class="text-gray-500 text-lg max-w-xl mx-auto">تحليل عبر الإنترنت، فحص محلي، ودعم ملفات CSV في مكان واحد</p>
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <!-- بطاقات مع tilt-effect -->
                    <div v-for="(card, idx) in [
                        { icon: 'search', color: 'blue', title: 'تحليل فوري عبر الإنترنت', desc: 'يدخل المستخدم خبراً أو رابطاً ويحصل على تحليل عميق من مصادر متعددة.' },
                        { icon: 'csv', color: 'purple', title: 'فحص ملفات CSV', desc: 'ارفع ملف CSV يحتوي على مئات الأخبار، وسيقوم النظام بمقارنتها.' },
                        { icon: 'local', color: 'emerald', title: 'المحلل المحلي (AraBERT)', desc: 'نموذج ذكاء اصطناعي يعمل على جهازك بدون إنترنت.' },
                        { icon: 'sources', color: 'rose', title: 'مصادر موثوقة ومتنوعة', desc: 'يعتمد على مزودي أخبار عالميين وGoogle Fact Check.' },
                        { icon: 'ai', color: 'amber', title: 'AI مساعد وليس حاكماً', desc: 'يُستخدم الذكاء الاصطناعي لتفسير النتائج وتعزيز الدقة.' },
                        { icon: 'reports', color: 'cyan', title: 'تقارير وتنبيهات', desc: 'تصدير CSV، وتنبيهات فورية عند اكتشاف أخبار مضللة.' }
                    ]" :key="idx"
                        class="feature-card tilt-card group relative p-8 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-white/10 transition-all duration-500 hover:bg-white/[0.04] reveal" data-reveal="up" :style="{ transitionDelay: idx * 0.1 + 's' }">
                        <div class="absolute inset-0 rounded-2xl bg-gradient-to-b opacity-0 group-hover:opacity-100 transition-opacity duration-500" :class="`from-${card.color}-600/5 to-transparent`"></div>
                        <div class="relative">
                            <div class="w-14 h-14 rounded-2xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-300" :class="`bg-${card.color}-500/10`">
                                <!-- أيقونة SVG مبسطة -->
                                <span class="text-2xl" :class="`text-${card.color}-400`">⚡</span>
                            </div>
                            <h3 class="text-xl font-bold text-white mb-3">{{ card.title }}</h3>
                            <p class="text-gray-400 leading-relaxed">{{ card.desc }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== قسم كيف يعمل (خط زمني متحرك) ===== -->
        <section id="how-it-works" class="relative z-10 py-24 md:py-32 px-6">
            <div class="max-w-5xl mx-auto">
                <div class="text-center mb-16 md:mb-20 reveal" data-reveal="up">
                    <span class="inline-block text-sm font-semibold text-purple-400 tracking-widest uppercase mb-4">كيف يعمل</span>
                    <h2 class="text-3xl md:text-5xl font-bold text-white mb-4">ثلاث خطوات فقط</h2>
                    <p class="text-gray-500 text-lg max-w-xl mx-auto">من إدخال الخبر إلى الحصول على تقرير موثوق</p>
                </div>

                <div class="relative">
                    <!-- خط متحرك -->
                    <div class="absolute right-[27px] md:right-1/2 top-0 bottom-0 w-px bg-white/10 hidden md:block"></div>
                    <div class="absolute right-[27px] md:right-1/2 top-0 w-px bg-gradient-to-b from-blue-500 via-purple-500 to-cyan-500 hidden md:block transition-all duration-1000" :style="{ height: scrollProgress > 50 ? '100%' : '0%' }"></div>

                    <div class="space-y-12 md:space-y-20">
                        <!-- خطوات بنفس الهيكل السابق ولكن بإضافة حركة عند الظهور -->
                        <div v-for="(step, i) in [
                            { num: '01', title: 'أدخل الخبر أو ارفع ملف CSV', desc: 'انسخ نص الخبر، أو ارفع ملف CSV يحتوي على مجموعة من الأخبار لتُحلل مرة واحدة.', color: 'blue', side: 'left' },
                            { num: '02', title: 'تحليل ذكي متعدد الطبقات', desc: 'يُحلل الخبر عبر الإنترنت بمصادر متعددة، ويُفحص محلياً باستخدام AraBERT.', color: 'purple', side: 'right' },
                            { num: '03', title: 'تقرير مفصل بالنتائج', desc: 'تحصل على تصنيف، نسبة ثقة، قائمة المصادر، وإمكانية التحميل كـ CSV.', color: 'cyan', side: 'left' }
                        ]" :key="i"
                            class="relative flex flex-col md:flex-row items-center gap-8 reveal" :data-reveal="step.side">
                            <div class="md:w-1/2 md:text-left md:pl-16 order-2 md:order-1" :class="step.side === 'right' ? 'md:order-1' : 'md:order-1'">
                                <span class="inline-block text-xs font-bold px-3 py-1 rounded-full mb-3" :class="`text-${step.color}-400 bg-${step.color}-400/10`">الخطوة {{ step.num }}</span>
                                <h3 class="text-2xl font-bold text-white mb-3">{{ step.title }}</h3>
                                <p class="text-gray-400 leading-relaxed">{{ step.desc }}</p>
                            </div>
                            <div class="relative z-10 order-1 md:order-2">
                                <div class="w-14 h-14 rounded-full bg-[#0e1018] border-2 flex items-center justify-center shadow-lg step-circle" :class="`border-${step.color}-500 shadow-${step.color}-500/20`">
                                    <span class="text-xl font-bold" :class="`text-${step.color}-400`">{{ i + 1 }}</span>
                                </div>
                            </div>
                            <div class="md:w-1/2 md:pr-16 order-3" v-if="step.side === 'right' || true">
                                <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/5">
                                    <div class="flex items-center gap-3 p-3 rounded-xl bg-white/[0.03] border border-white/5">
                                        <span class="text-sm text-gray-400">تجربة تفاعلية...</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== قسم الإحصائيات مع عدادات ===== -->
        <section id="stats" class="relative z-10 py-24 md:py-32 px-6">
            <div class="max-w-7xl mx-auto">
                <div class="relative p-10 md:p-16 rounded-3xl bg-white/[0.02] border border-white/5 overflow-hidden reveal" data-reveal="up">
                    <div class="absolute inset-0 bg-gradient-to-bl from-blue-600/5 via-transparent to-purple-600/5 pointer-events-none"></div>
                    <div class="relative">
                        <div class="text-center mb-12">
                            <span class="inline-block text-sm font-semibold text-cyan-400 tracking-widest uppercase mb-4">أرقامنا</span>
                            <h2 class="text-3xl md:text-5xl font-bold text-white">ثقة مبنية على نتائج</h2>
                        </div>
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-8 md:gap-12">
                            <div class="text-center stat-item">
                                <div class="text-4xl md:text-5xl font-bold bg-gradient-to-l from-blue-400 to-cyan-400 bg-clip-text text-transparent mb-2">
                                    <span class="countup" data-target="2.1" data-suffix="M+" data-decimals="1">0M+</span>
                                </div>
                                <p class="text-gray-500 text-sm">خبر تم تحليله</p>
                            </div>
                            <div class="text-center stat-item">
                                <div class="text-4xl md:text-5xl font-bold bg-gradient-to-l from-purple-400 to-pink-400 bg-clip-text text-transparent mb-2">
                                    <span class="countup" data-target="98.5" data-suffix="%" data-decimals="1">0%</span>
                                </div>
                                <p class="text-gray-500 text-sm">نسبة الدقة</p>
                            </div>
                            <div class="text-center stat-item">
                                <div class="text-4xl md:text-5xl font-bold bg-gradient-to-l from-emerald-400 to-cyan-400 bg-clip-text text-transparent mb-2">ثلاثة</div>
                                <p class="text-gray-500 text-sm">مصادر بيانات على الأقل</p>
                            </div>
                            <div class="text-center stat-item">
                                <div class="text-4xl md:text-5xl font-bold bg-gradient-to-l from-amber-400 to-orange-400 bg-clip-text text-transparent mb-2">محلي + سحابي</div>
                                <p class="text-gray-500 text-sm">نماذج تحليل هجينة</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- CTA و Footer (اختصار للحفاظ على الطول لكن مع تحسينات) -->
        <section id="cta" class="relative z-10 py-24 md:py-32 px-6">
            <div class="max-w-3xl mx-auto text-center reveal" data-reveal="up">
                <div class="relative p-10 md:p-16 rounded-3xl overflow-hidden">
                    <div class="absolute inset-0 bg-gradient-to-bl from-blue-600/20 via-purple-600/20 to-cyan-600/20"></div>
                    <div class="absolute inset-0 bg-[#07080f]/60"></div>
                    <div class="absolute inset-0 border border-white/10 rounded-3xl"></div>
                    <div class="relative">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center mx-auto mb-8 shadow-2xl shadow-blue-600/30 icon-float">
                            <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                        </div>
                        <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">لا تكن ضحية الأخبار الزائفة</h2>
                        <p class="text-gray-400 text-lg mb-10 max-w-lg mx-auto">انضم إلى آلاف المستخدمين الذين يثقون في FNDS للتحقق من صحة الأخبار قبل مشاركتها.</p>
                        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                            <Link v-if="canRegister" :href="route('register')" class="group px-10 py-4 text-base font-semibold text-white bg-gradient-to-l from-blue-600 to-purple-600 rounded-2xl transition-all duration-300 shadow-2xl shadow-blue-600/25 hover:shadow-blue-500/40 hover:-translate-y-1">ابدأ مجاناً الآن</Link>
                            <Link v-if="canLogin" :href="route('login')" class="px-10 py-4 text-base font-semibold text-gray-300 hover:text-white transition-colors">لديك حساب؟ سجّل دخولك</Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer class="relative z-10 border-t border-white/5 py-12 px-6">
            <!-- نفس footer السابق -->
            <div class="max-w-7xl mx-auto flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-purple-600 rounded-lg flex items-center justify-center"><img src="/images/fnds-logo.png" alt="FNDS" class="w-5 h-5 rounded-lg" /></div>
                    <span class="text-sm text-gray-500">© 2026 FNDS. جميع الحقوق محفوظة.</span>
                </div>
                <div class="flex items-center gap-6 text-sm text-gray-500">
                    <a href="#" class="hover:text-white transition-colors">سياسة الخصوصية</a>
                    <a href="#" class="hover:text-white transition-colors">شروط الاستخدام</a>
                    <a href="#" class="hover:text-white transition-colors">تواصل معنا</a>
                </div>
            </div>
        </footer>
    </div>
</template>

<style>
/* ===== تأثيرات عالمية ===== */
@keyframes pulse-slow {
    0%, 100% { opacity: 0.4; transform: scale(1); }
    50% { opacity: 0.7; transform: scale(1.1); }
}
.animate-pulse-slow { animation: pulse-slow 8s ease-in-out infinite; }

/* مؤشر مخصص */
.custom-cursor { position: fixed; z-index: 1000; pointer-events: none; mix-blend-mode: difference; }
.cursor-dot { width: 6px; height: 6px; background: white; border-radius: 50%; margin-left: -3px; margin-top: -3px; }
.cursor-ring { position: absolute; top: -20px; left: -20px; animation: spin 4s linear infinite; }
@keyframes spin { 100% { transform: rotate(360deg); } }
.cursor-trail { position: fixed; width: 4px; height: 4px; background: #60a5fa; border-radius: 50%; pointer-events: none; z-index: 999; }

/* ضوء الماوس */
.mouse-glow { position: fixed; width: 400px; height: 400px; border-radius: 50%; background: radial-gradient(circle, rgba(59,130,246,0.08) 0%, transparent 70%); transform: translate(-50%, -50%); pointer-events: none; z-index: 0; }

/* تأثير Glitch نص */
.glitch-text { animation: glitch 2s infinite; }
@keyframes glitch {
    0% { text-shadow: 0 0 0 transparent; }
    15% { text-shadow: -2px 2px #ff00c8, 2px -2px #00ffff; }
    30% { text-shadow: 2px -2px #ff00c8, -2px 2px #00ffff; }
    45% { text-shadow: -1px 1px #ff00c8, 1px -1px #00ffff; }
    60% { text-shadow: 0 0 0 transparent; }
    100% { text-shadow: 0 0 0 transparent; }
}

/* Tilt effect (بسيط عبر CSS hover) */
.tilt-card { transition: transform 0.2s ease; }
.tilt-card:hover { transform: perspective(500px) rotateX(2deg) rotateY(-2deg) scale(1.02); }

/* Reveal */
.reveal { opacity: 0; }
.reveal[data-reveal="up"] { transform: translateY(30px); }
.reveal[data-reveal="left"] { transform: translateX(-30px); }
.reveal[data-reveal="right"] { transform: translateX(30px); }
.reveal.revealed { opacity: 1; transform: translate(0, 0); transition: opacity 0.8s cubic-bezier(0.16, 1, 0.3, 1), transform 0.8s cubic-bezier(0.16, 1, 0.3, 1); }

.feature-card:hover { transform: translateY(-5px) scale(1.01); }
.step-circle:hover { box-shadow: 0 0 20px currentColor; }
.icon-float { animation: iconFloat 3s ease-in-out infinite; }
@keyframes iconFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }

/* Parallax */
.parallax-slow, .parallax-medium, .parallax-fast { will-change: transform; }

/* شريط التمرير */
::-webkit-scrollbar { width: 6px; }
::-webkit-scrollbar-track { background: #07080f; }
::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 3px; }
::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.2); }
.slide-enter-active, .slide-leave-active { transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1); }
.slide-enter-from, .slide-leave-to { opacity: 0; transform: translateY(-10px); }
</style>