<?php

use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this yii\web\View */
/* @var $initialJobNo string|null */
/* @var $hasApiKey bool */
/* @var $modelName string */
/* @var $jobs array */

$this->title = 'AI ผู้ช่วยเช็ค Job & สต๊อก';
$chatUrl = Url::to(['/ai-assistant/chat']);
$csrfToken = Yii::$app->request->getCsrfToken();
?>

<div class="min-h-screen bg-slate-50 flex flex-col max-w-3xl mx-auto shadow-sm border-x border-slate-200">
    <!-- Top Header -->
    <div class="sticky top-0 z-20 bg-gradient-to-r from-emerald-100/90 via-teal-50/70 to-white text-slate-900 px-4 py-3.5 border-b border-emerald-200/80">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <a href="<?= Url::to(['/vehicle-usage/portal']) ?>" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition" title="กลับหน้าหลัก">
                    <i class="fas fa-arrow-left text-sm"></i>
                </a>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-center shrink-0">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 text-emerald-600" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 2.5L14.3 9.2L21 11.5L14.3 13.8L12 20.5L9.7 13.8L3 11.5L9.7 9.2L12 2.5Z" fill="currentColor"/>
                        <circle cx="18.5" cy="5.5" r="1.5" fill="#0284C7"/>
                        <circle cx="5.5" cy="18" r="1.2" fill="#059669" opacity="0.7"/>
                    </svg>
                </div>
                <div>
                    <h1 class="text-sm font-bold text-slate-900 leading-tight flex items-center gap-1.5">
                        MCO Smart Assistant
                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-semibold">AI</span>
                    </h1>
                    <p class="text-[11px] text-slate-500">
                        <?= ($provider ?? 'openrouter') === 'gemini' ? 'Google Gemini API' : 'OpenRouter' ?> • <?= Html::encode($modelName) ?>
                    </p>
                </div>
            </div>
            <button type="button" id="btn-clear-chat" class="text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 px-3 py-1.5 rounded-lg transition">
                <i class="fas fa-trash-alt mr-1"></i>ล้างแชท
            </button>
        </div>

        <!-- Job Selector Bar -->
        <div class="mt-3 flex items-center gap-2">
            <label for="ai-job-select" class="text-xs font-medium text-blue-100 whitespace-nowrap">
                <i class="fas fa-briefcase mr-1"></i>ใบงาน (Job):
            </label>
            <select id="ai-job-select" class="flex-1 text-xs text-slate-800 bg-white rounded-lg px-2.5 py-1.5 border-0 focus:ring-2 focus:ring-cyan-300">
                <option value="">-- ไม่ระบุ (ถามทั่วไป / พิมพ์เลข Job เอง) --</option>
                <?php foreach ($jobs as $j): ?>
                    <?php
                    $jno = $j['job_no'];
                    $label = $jno . (!empty($j['customer_name']) ? ' - ' . mb_substr($j['customer_name'], 0, 40) : '');
                    ?>
                    <option value="<?= Html::encode($jno) ?>" <?= ($initialJobNo === $jno) ? 'selected' : '' ?>>
                        <?= Html::encode($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <?php if (!$hasApiKey): ?>
        <div class="m-4 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs leading-relaxed">
            <div class="font-bold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i>ยังไม่ได้ตั้งค่า AI API Key</div>
            กรุณาเพิ่มค่า <code>'gemini_api_key' =&gt; 'AIza...'</code> (Google Gemini โดยตรง) หรือ <code>'openrouter_api_key' =&gt; 'sk-or-v1-...'</code> (OpenRouter) ในไฟล์ <code>backend/config/params-local.php</code> ก่อนเริ่มใช้งานครับ
        </div>
    <?php endif; ?>

    <!-- Quick Prompt Chips -->
    <div id="quick-prompt-strip" class="px-4 pt-3 pb-2 bg-white border-b border-slate-200 flex gap-2 overflow-x-auto no-scrollbar cursor-grab select-none">
        <button type="button" class="quick-prompt shrink-0 text-xs bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-medium px-3 py-1.5 rounded-full border border-indigo-200 transition"
                data-prompt="Job นี้ต้องใช้อะไหล่หรือสินค้าอะไรบ้าง และมีสต๊อกคงเหลือในคลังครบหรือยัง?">
            <i class="fas fa-boxes mr-1"></i>เช็คอะไหล่ & สต๊อก
        </button>
        <button type="button" class="quick-prompt shrink-0 text-xs bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-medium px-3 py-1.5 rounded-full border border-emerald-200 transition"
                data-prompt="Job นี้มีการเปิด PR, PO หรือ None PR สั่งซื้อของเข้าหรือยัง? สถานะเป็นอย่างไรบ้าง">
            <i class="fas fa-shopping-cart mr-1"></i>เช็คสถานะสั่งซื้อ PR/PO
        </button>
        <button type="button" class="quick-prompt shrink-0 text-xs bg-amber-50 hover:bg-amber-100 text-amber-700 font-medium px-3 py-1.5 rounded-full border border-amber-200 transition"
                data-prompt="สรุปต้นทุนรวมของ Job นี้ (ค่าสั่งซื้อ + ค่าใช้จ่ายการใช้รถ/ค่าน้ำมัน) เทียบกับมูลค่าใบงานให้หน่อย">
            <i class="fas fa-calculator mr-1"></i>สรุปต้นทุน + ค่ารถ
        </button>
        <button type="button" class="quick-prompt shrink-0 text-xs bg-green-50 hover:bg-green-100 text-green-700 font-medium px-3 py-1.5 rounded-full border border-green-200 transition"
                data-prompt="ส่งสรุปยอดการใช้งานรถ คน และค่าแรงของวันนี้เข้า LINE OA ให้หน่อย">
            <i class="fab fa-line mr-1"></i>ส่งสรุปใช้รถเข้า LINE
        </button>
    </div>

    <!-- Chat Messages Area -->
    <div id="chat-messages" class="flex-1 overflow-y-auto p-4 space-y-4">
        <div class="flex items-start gap-2.5">
            <div class="w-8 h-8 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0 shadow-sm">
                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2.5L14.3 9.2L21 11.5L14.3 13.8L12 20.5L9.7 13.8L3 11.5L9.7 9.2L12 2.5Z" fill="currentColor"/>
                    <circle cx="18.5" cy="5.5" r="1.5" fill="#38BDF8"/>
                </svg>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl rounded-tl-sm px-4 py-3 text-sm text-slate-700 shadow-sm max-w-[85%]">
                สวัสดีครับ! ผมคือ <strong>MCO Smart Assistant</strong><br>
                เลือก <b>เลขที่ Job</b> ด้านบนแล้วกดปุ่มคำถามด่วน หรือพิมพ์ถามได้เลย เช่น:<br>
                <ul class="list-disc pl-5 mt-1.5 space-y-0.5 text-xs text-slate-600">
                    <li>"Job RY-QT26-000103 ใช้อะไหล่อะไรบ้าง มีของในคลังหรือยัง?"</li>
                    <li>"เช็คสต๊อกและราคาทุนของสินค้าชื่อ ..."</li>
                    <li>"สรุปต้นทุนสั่งซื้อและค่ารถของ Job นี้"</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Input Bar -->
    <div class="sticky bottom-0 bg-white border-t border-slate-200 p-3">
        <form id="ai-chat-form" class="flex items-end gap-2">
            <textarea id="ai-input" rows="1" placeholder="พิมพ์คำถาม เช่น เช็คอะไหล่และสต๊อกของ Job นี้..."
                      class="flex-1 resize-none rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 max-h-32"></textarea>
            <button type="submit" id="ai-send-btn"
                    class="h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white font-semibold text-sm flex items-center gap-1.5 shadow-sm transition">
                <i class="fas fa-paper-plane"></i>
                <span class="hidden sm:inline">ส่ง</span>
            </button>
        </form>
    </div>
</div>

<script>
(function() {
    const chatUrl = <?= json_encode($chatUrl) ?>;
    const csrfToken = <?= json_encode($csrfToken) ?>;
    const messagesEl = document.getElementById('chat-messages');
    const formEl = document.getElementById('ai-chat-form');
    const inputEl = document.getElementById('ai-input');
    const sendBtn = document.getElementById('ai-send-btn');
    const jobSelect = document.getElementById('ai-job-select');
    const clearBtn = document.getElementById('btn-clear-chat');

    let history = [];
    let isLoading = false;

    function escapeHtml(text) {
        return text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function renderMarkdown(text) {
        let html = escapeHtml(text || '');
        html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
        html = html.replace(/`([^`]+)`/g, '<code class="bg-slate-100 text-indigo-700 px-1 py-0.5 rounded text-xs">$1</code>');
        html = html.replace(/\n/g, '<br>');
        return html;
    }

    function appendMessage(role, content, toolsUsed) {
        const wrapper = document.createElement('div');
        if (role === 'user') {
            wrapper.className = 'flex justify-end';
            wrapper.innerHTML =
                '<div class="bg-indigo-600 text-white rounded-2xl rounded-tr-sm px-4 py-2.5 text-sm shadow-sm max-w-[85%]">' +
                escapeHtml(content).replace(/\n/g, '<br>') +
                '</div>';
        } else {
            let toolsHtml = '';
            if (Array.isArray(toolsUsed) && toolsUsed.length > 0) {
                const names = [...new Set(toolsUsed.map(t => t.name))];
                toolsHtml = '<div class="mt-2 pt-2 border-t border-slate-100 flex flex-wrap gap-1">' +
                    names.map(n => '<span class="text-[10px] bg-slate-100 text-slate-500 px-2 py-0.5 rounded-full"><i class="fas fa-database mr-1"></i>' + escapeHtml(n) + '</span>').join('') +
                    '</div>';
            }
            wrapper.className = 'flex items-start gap-2.5';
            wrapper.innerHTML =
                '<div class="w-8 h-8 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0 shadow-sm">' +
                '<svg viewBox="0 0 24 24" class="w-4 h-4" fill="none"><path d="M12 2.5L14.3 9.2L21 11.5L14.3 13.8L12 20.5L9.7 13.8L3 11.5L9.7 9.2L12 2.5Z" fill="currentColor"/><circle cx="18.5" cy="5.5" r="1.5" fill="#38BDF8"/></svg></div>' +
                '<div class="bg-white border border-slate-200 rounded-2xl rounded-tl-sm px-4 py-3 text-sm text-slate-800 shadow-sm max-w-[85%] leading-relaxed">' +
                renderMarkdown(content) + toolsHtml +
                '</div>';
        }
        messagesEl.appendChild(wrapper);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function appendLoading() {
        const el = document.createElement('div');
        el.id = 'ai-loading-bubble';
        el.className = 'flex items-start gap-2.5';
        el.innerHTML =
            '<div class="w-8 h-8 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-600 flex items-center justify-center shrink-0 shadow-sm">' +
            '<svg viewBox="0 0 24 24" class="w-4 h-4" fill="none"><path d="M12 2.5L14.3 9.2L21 11.5L14.3 13.8L12 20.5L9.7 13.8L3 11.5L9.7 9.2L12 2.5Z" fill="currentColor"/><circle cx="18.5" cy="5.5" r="1.5" fill="#38BDF8"/></svg></div>' +
            '<div class="bg-white border border-slate-200 rounded-2xl rounded-tl-sm px-4 py-3 text-xs text-slate-500 shadow-sm flex items-center gap-2">' +
            '<i class="fas fa-spinner fa-spin text-indigo-600"></i> กำลังค้นหาข้อมูลในระบบ MCO ERP...' +
            '</div>';
        messagesEl.appendChild(el);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function removeLoading() {
        const el = document.getElementById('ai-loading-bubble');
        if (el) el.remove();
    }

    async function sendMessage(text) {
        if (isLoading || !text.trim()) return;
        isLoading = true;
        sendBtn.disabled = true;

        const jobNo = jobSelect.value || '';
        appendMessage('user', text);
        inputEl.value = '';
        appendLoading();

        try {
            const res = await fetch(chatUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({
                    message: text,
                    history: history,
                    job_no: jobNo
                })
            });
            const data = await res.json();
            removeLoading();

            if (data && data.success) {
                appendMessage('assistant', data.reply, data.tools_used || []);
                history.push({ role: 'user', content: text });
                history.push({ role: 'assistant', content: data.reply });
            } else {
                appendMessage('assistant', '⚠️ ' + ((data && data.error) ? data.error : 'เกิดข้อผิดพลาดในการเชื่อมต่อ AI'));
            }
        } catch (err) {
            removeLoading();
            appendMessage('assistant', '⚠️ ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: ' + err.message);
        } finally {
            isLoading = false;
            sendBtn.disabled = false;
            inputEl.focus();
        }
    }

    formEl.addEventListener('submit', function(e) {
        e.preventDefault();
        sendMessage(inputEl.value);
    });

    inputEl.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage(inputEl.value);
        }
    });

    document.querySelectorAll('.quick-prompt').forEach(btn => {
        btn.addEventListener('click', function() {
            const prompt = this.getAttribute('data-prompt');
            sendMessage(prompt);
        });
    });

    clearBtn.addEventListener('click', function() {
        history = [];
        messagesEl.innerHTML = '';
        appendMessage('assistant', 'ล้างประวัติการสนทนาแล้วครับ พิมพ์คำถามใหม่ได้เลย');
    });

    // Enable mouse drag-to-scroll and wheel horizontal scroll on quick prompt strip
    const qpStrip = document.getElementById('quick-prompt-strip');
    if (qpStrip) {
        let isDown = false, startX = 0, scrollLeft = 0;
        qpStrip.addEventListener('mousedown', (e) => {
            isDown = true;
            qpStrip.classList.add('cursor-grabbing');
            startX = e.pageX - qpStrip.offsetLeft;
            scrollLeft = qpStrip.scrollLeft;
        });
        const stopDrag = () => { isDown = false; qpStrip.classList.remove('cursor-grabbing'); };
        qpStrip.addEventListener('mouseleave', stopDrag);
        qpStrip.addEventListener('mouseup', stopDrag);
        qpStrip.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - qpStrip.offsetLeft;
            qpStrip.scrollLeft = scrollLeft - (x - startX) * 1.4;
        });
        qpStrip.addEventListener('wheel', (e) => {
            if (Math.abs(e.deltaY) > 0) {
                e.preventDefault();
                qpStrip.scrollLeft += e.deltaY;
            }
        }, { passive: false });
    }
})();
</script>
