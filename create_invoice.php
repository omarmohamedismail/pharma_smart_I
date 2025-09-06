<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <title>فاتورة المبيعات</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    @media print {
      .no-print { display: none !important; }
      input, select, textarea { border: none !important; background: transparent !important; }
    }
  </style>
</head>
<body class="bg-gray-900 font-sans text-gray-200">

<div class="max-w-7xl mx-auto bg-gray-800 border border-yellow-600 shadow-2xl rounded-2xl p-6 mt-6">

  <!-- بيانات الصيدلية -->
  <div class="flex justify-between items-center border-b border-yellow-600 pb-4 mb-6">
    <div>
      <h1 class="text-2xl font-bold text-yellow-400">🏥 صيدلية الأمل</h1>
      <p class="text-sm text-gray-400">العنوان: شارع الثورة - القاهرة</p>
      <p class="text-sm text-gray-400">📞 0100000000</p>
      <p class="text-sm text-gray-400">الرقم الضريبي: 123-456-789</p>
    </div>
    <div class="flex flex-col items-center space-y-2">
      <img src="https://via.placeholder.com/80x80" alt="Logo" class="rounded-full border-2 border-yellow-500">
      <!-- QR Code -->
      <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=%D9%81%D8%A7%D8%AA%D9%88%D8%B1%D8%A9%20%D9%85%D8%A8%D9%8A%D8%B9%D8%A7%D8%AA" alt="QR" class="border border-yellow-500 rounded">
    </div>
  </div>

  <!-- رأس الفاتورة -->
  <div class="flex items-center justify-between mb-3">
    <h2 class="text-xl font-bold text-yellow-400">🧾 فاتورة مبيعات</h2>
    <span id="statusBadge" class="text-xs px-3 py-1 rounded-full bg-green-600 font-bold">✅ مدفوعة بالكامل</span>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div>
      <label class="block text-sm font-bold text-yellow-400">رقم الفاتورة</label>
      <input id="invoiceNo" type="text" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="1001">
    </div>
    <div>
      <label class="block text-sm font-bold text-yellow-400">التاريخ</label>
      <input id="invoiceDate" type="date" class="w-full bg-gray-900 border border-gray-600 p-2 rounded">
    </div>
    <div>
      <label class="block text-sm font-bold text-yellow-400">اسم العميل</label>
      <input id="customerName" type="text" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" placeholder="اسم العميل">
      <p id="customerHint" class="text-xs text-gray-400 mt-1 hidden">🔎 اختر الدفع (آجل) ثم اضغط هنا لاختيار عميل من القائمة.</p>
    </div>
    <div>
      <label class="block text-sm font-bold text-yellow-400">طريقة الدفع</label>
      <select id="paymentMethod" class="w-full bg-gray-900 border border-gray-600 p-2 rounded">
        <option>كاش</option>
        <option>فيزا</option>
        <option>آجل</option>
        <option>توصيل منزلي</option>
      </select>
    </div>
  </div>

  <!-- حقول التوصيل (تظهر مع "توصيل منزلي") -->
  <div id="deliveryFields" class="hidden grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="md:col-span-2">
      <label class="block text-sm font-bold text-yellow-400">📍 العنوان</label>
      <input id="deliveryAddress" type="text" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" placeholder="ادخل عنوان التوصيل">
    </div>
    <div>
      <label class="block text-sm font-bold text-yellow-400">📞 الهاتف</label>
      <input id="deliveryPhone" type="text" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" placeholder="ادخل رقم الهاتف">
    </div>
    <div>
      <label class="block text-sm font-bold text-yellow-400">📝 ملاحظات</label>
      <input id="deliveryNotes" type="text" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" placeholder="ملاحظات التوصيل (اختياري)">
    </div>
    <div>
      <label class="block text-sm font-bold text-yellow-400">🚚 تكلفة التوصيل</label>
      <input id="deliveryFee" type="number" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="30" min="0">
      <p class="text-xs text-gray-400 mt-1">يتم إضافتها تلقائيًا للصافي.</p>
    </div>
    <div>
      <label class="block text-sm font-bold text-yellow-400">⏱️ زمن التوصيل المتوقع</label>
      <input id="deliveryETA" type="text" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="من 1 إلى 3 ساعات">
    </div>
  </div>

  <!-- مودال اختيار العميل -->
  <div id="customerModal" class="no-print fixed inset-0 bg-black bg-opacity-70 hidden z-50">
    <div class="w-full h-full flex items-center justify-center p-4" onclick="modalBackdropClick(event)">
      <div class="bg-gray-800 rounded-2xl w-full max-w-xl shadow-2xl border border-gray-700" onclick="event.stopPropagation()">
        <div class="p-4 border-b border-gray-700 flex items-center justify-between">
          <h3 class="text-lg font-bold text-yellow-400">اختر عميلًا</h3>
          <button class="text-gray-300 hover:text-white" onclick="closeCustomerModal()">✖</button>
        </div>
        <div class="p-4 space-y-3">
          <div class="flex gap-2">
            <input id="customerSearch" type="text" placeholder="ابحث بالاسم أو الهاتف..." class="flex-1 bg-gray-900 border border-gray-600 p-2 rounded">
            <button class="px-3 py-2 bg-teal-600 hover:bg-teal-700 rounded text-white" onclick="clearCustomerSearch()">مسح</button>
          </div>
          <ul id="customerList" class="max-h-80 overflow-y-auto divide-y divide-gray-700 rounded border border-gray-700"></ul>
          <div class="pt-2 border-t border-gray-700">
            <button class="w-full bg-purple-600 hover:bg-purple-700 text-white p-2 rounded" onclick="quickAddCustomer()">➕ إضافة عميل سريعًا</button>
          </div>
        </div>
        <div class="p-4 border-t border-gray-700 text-right">
          <button class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded" onclick="closeCustomerModal()">إغلاق</button>
        </div>
      </div>
    </div>
  </div>

  <!-- جدول المنتجات -->
  <div class="overflow-x-auto">
    <table class="w-full border border-gray-600 text-sm text-center mb-6 min-w-[900px]">
      <thead class="bg-gray-700 text-yellow-400">
        <tr>
          <th class="border border-gray-600 p-2">م</th>
          <th class="border border-gray-600 p-2">اسم الدواء</th>
          <th class="border border-gray-600 p-2">كود</th>
          <th class="border border-gray-600 p-2">ت.إنتاج</th>
          <th class="border border-gray-600 p-2">ت.انتهاء</th>
          <th class="border border-gray-600 p-2">الكمية</th>
          <th class="border border-gray-600 p-2">السعر</th>
          <th class="border border-gray-600 p-2">الإجمالي</th>
          <th class="border border-gray-600 p-2 no-print">إجراء</th>
        </tr>
      </thead>
      <tbody id="invoiceItems">
        <tr>
          <td class="border border-gray-600 p-2">1</td>
          <td class="border border-gray-600 p-2"><input type="text" class="w-full bg-gray-900 border border-gray-600 p-1" placeholder="اسم المنتج"></td>
          <td class="border border-gray-600 p-2"><input type="text" class="w-full bg-gray-900 border border-gray-600 p-1" placeholder="كود"></td>
          <td class="border border-gray-600 p-2"><input type="date" class="w-full bg-gray-900 border border-gray-600 p-1"></td>
          <td class="border border-gray-600 p-2"><input type="date" class="w-full bg-gray-900 border border-gray-600 p-1"></td>
          <td class="border border-gray-600 p-2"><input type="number" class="qty w-full bg-gray-900 border border-gray-600 p-1" value="1" min="0"></td>
          <td class="border border-gray-600 p-2"><input type="number" class="price w-full bg-gray-900 border border-gray-600 p-1" value="0" min="0"></td>
          <td class="border border-gray-600 p-2 total">0</td>
          <td class="border border-gray-600 p-2 no-print"><button onclick="removeRow(this)" class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded">🗑️</button></td>
        </tr>
      </tbody>
    </table>
  </div>

  <button onclick="addRow()" class="no-print bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded mb-6">➕ إضافة صف</button>

  <!-- ملاحظات -->
  <div class="mb-6">
    <label class="block text-sm font-bold text-yellow-400">ملاحظات / تعليمات الاستخدام</label>
    <textarea class="w-full bg-gray-900 border border-gray-600 p-2 rounded" rows="2" placeholder="أدخل أي ملاحظات هنا (مثل يحفظ بعيدًا عن متناول الأطفال)"></textarea>
  </div>

  <!-- الإجماليات -->
  <div class="grid grid-cols-1 md:grid-cols-6 gap-4 text-sm">
    <div>
      <label class="block font-bold text-yellow-400">إجمالي الفاتورة</label>
      <input id="totalAmount" type="text" readonly class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="0">
    </div>
    <div>
      <label class="block font-bold text-yellow-400">خصم</label>
      <input id="discount" type="number" class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="0">
    </div>
    <div>
      <label class="block font-bold text-yellow-400">الضريبة (14%)</label>
      <input id="taxAmount" type="text" readonly class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="0">
    </div>
    <div>
      <label class="block font-bold text-yellow-400">🚚 التوصيل</label>
      <input id="shippingShown" type="text" readonly class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="0">
    </div>
    <div>
      <label class="block font-bold text-yellow-400">النقاط المكتسبة</label>
      <input id="points" type="text" readonly class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="0">
    </div>
    <div>
      <label class="block font-bold text-yellow-400">الصافي</label>
      <input id="netAmount" type="text" readonly class="w-full bg-gray-900 border border-gray-600 p-2 rounded" value="0">
    </div>
  </div>

  <!-- توقيع -->
  <div class="flex justify-between mt-10 text-sm">
    <div class="text-center">
      <p class="text-yellow-400 font-bold">توقيع العميل</p>
      <div class="h-16 border-b border-gray-600 w-48 mx-auto"></div>
    </div>
    <div class="text-center">
      <p class="text-yellow-400 font-bold">توقيع الصيدلي</p>
      <div class="h-16 border-b border-gray-600 w-48 mx-auto"></div>
    </div>
  </div>

  <!-- إضافات -->
  <div class="mt-10 border-t border-yellow-600 pt-4 text-sm">
    <p class="mb-2">🔗 <span class="text-yellow-400">رابط تقييم الخدمة:</span> <a href="#" class="text-teal-400">اضغط هنا</a></p>
    <p class="mb-2">📦 <span class="text-yellow-400">تتبع الشحنة:</span> <a href="#" class="text-teal-400">tracking123</a></p>
    <p class="mb-2">⭐ <span class="text-yellow-400">مشترياتك السابقة:</span> هذا هو طلبك رقم 5</p>
    <p class="mb-2">💡 <span class="text-yellow-400">اقتراح:</span> جرّب مكمل فيتامين C لتحسين المناعة</p>
  </div>

  <!-- أزرار -->
  <div class="flex justify-between mt-6 no-print">
    <div class="space-x-2 space-x-reverse">
      <button class="bg-yellow-500 hover:bg-yellow-600 text-gray-900 font-bold px-4 py-2 rounded">💾 حفظ</button>
      <button onclick="window.print()" class="bg-teal-500 hover:bg-teal-600 text-white px-4 py-2 rounded">🖨️ طباعة</button>
      <button class="bg-purple-500 hover:bg-purple-600 text-white px-4 py-2 rounded" onclick="resetForm()">🆕 جديد</button>
    </div>
  </div>
</div>

<script>
// ====== بيانات العملاء (مثال ثابت، بدلها لاحقًا ببيانات من قاعدة البيانات) ======
const customers = [
  { name: 'أحمد علي', phone: '01011111111' },
  { name: 'محمد حسن', phone: '01022222222' },
  { name: 'منى محمود', phone: '01033333333' },
  { name: 'إبراهيم سالم', phone: '01044444444' },
  { name: 'سارة خالد', phone: '01055555555' },
  { name: 'عمر إسماعيل', phone: '01066666666' }
];

// ====== مودال العملاء ======
const customerModal = document.getElementById('customerModal');
const customerSearch = document.getElementById('customerSearch');
const customerList = document.getElementById('customerList');
const customerNameInput = document.getElementById('customerName');
const customerHint = document.getElementById('customerHint');

function openCustomerModal() {
  renderCustomerList();
  customerSearch.value = '';
  customerModal.classList.remove('hidden');
  setTimeout(()=>customerSearch.focus(), 0);
}
function closeCustomerModal() {
  customerModal.classList.add('hidden');
}
function modalBackdropClick(e){
  // إغلاق عند الضغط خارج الصندوق
  if (e.target === e.currentTarget) closeCustomerModal();
}
function renderCustomerList(filter=''){
  const f = filter.trim().toLowerCase();
  customerList.innerHTML = '';
  const filtered = customers.filter(c => (c.name+c.phone).toLowerCase().includes(f));
  if(filtered.length===0){
    customerList.innerHTML = `<li class="p-3 text-center text-gray-400">لا توجد نتائج</li>`;
    return;
  }
  filtered.forEach(c=>{
    const li = document.createElement('li');
    li.className = "p-0";
    li.innerHTML = `
      <button class="w-full text-right px-4 py-3 hover:bg-gray-700 flex items-center justify-between">
        <span>${c.name}</span>
        <span class="text-xs text-gray-400">${c.phone}</span>
      </button>`;
    li.querySelector('button').addEventListener('click', ()=> selectCustomer(c.name));
    customerList.appendChild(li);
  });
}
function selectCustomer(name){
  customerNameInput.value = name;
  closeCustomerModal();
}
function clearCustomerSearch(){
  customerSearch.value=''; renderCustomerList();
}
function quickAddCustomer(){
  const n = prompt('ادخل اسم العميل:');
  if(n && n.trim()){
    customers.unshift({ name: n.trim(), phone: '' });
    renderCustomerList();
  }
}
customerSearch.addEventListener('input', ()=> renderCustomerList(customerSearch.value));
document.addEventListener('keydown', (e)=>{ if(e.key==='Escape') closeCustomerModal(); });

// افتح المودال فقط عندما يكون الدفع "آجل" ويضغط/يركز على خانة اسم العميل
customerNameInput.addEventListener('focus', ()=>{
  if (document.getElementById('paymentMethod').value === 'آجل') openCustomerModal();
});
customerNameInput.addEventListener('click', ()=>{
  if (document.getElementById('paymentMethod').value === 'آجل') openCustomerModal();
});

// ====== حسابات الفاتورة ======
function toNumber(v){
  const n = parseFloat(v);
  return isNaN(n) ? 0 : n;
}

function calcTotals() {
  const rows = document.querySelectorAll('#invoiceItems tr');
  let total = 0;
  rows.forEach(row => {
    const qty = toNumber(row.querySelector('.qty')?.value);
    const price = toNumber(row.querySelector('.price')?.value);
    const rowTotal = qty * price;
    const totalCell = row.querySelector('.total');
    if (totalCell) totalCell.innerText = rowTotal.toFixed(2);
    total += rowTotal;
  });

  document.getElementById('totalAmount').value = total.toFixed(2);

  const discount = toNumber(document.getElementById('discount').value);
  let afterDiscount = Math.max(total - discount, 0);

  const tax = (afterDiscount * 0.14);
  document.getElementById('taxAmount').value = tax.toFixed(2);

  // Shipping (only when delivery is selected)
  let shipping = 0;
  if (document.getElementById('paymentMethod').value === 'توصيل منزلي') {
    shipping = Math.max(0, toNumber(document.getElementById('deliveryFee')?.value || 0));
  }
  document.getElementById('shippingShown').value = shipping.toFixed(2);

  const net = afterDiscount + tax + shipping;
  document.getElementById('netAmount').value = net.toFixed(2);

  // Loyalty points: 1 نقطة لكل 10 جنيه من الصافي
  document.getElementById('points').value = Math.floor(net / 10);
}

function addRow() {
  const table = document.getElementById('invoiceItems');
  const row = table.insertRow();
  row.innerHTML = `
    <td class="border border-gray-600 p-2"></td>
    <td class="border border-gray-600 p-2"><input type="text" class="w-full bg-gray-900 border border-gray-600 p-1" placeholder="اسم المنتج"></td>
    <td class="border border-gray-600 p-2"><input type="text" class="w-full bg-gray-900 border border-gray-600 p-1" placeholder="كود"></td>
    <td class="border border-gray-600 p-2"><input type="date" class="w-full bg-gray-900 border border-gray-600 p-1"></td>
    <td class="border border-gray-600 p-2"><input type="date" class="w-full bg-gray-900 border border-gray-600 p-1"></td>
    <td class="border border-gray-600 p-2"><input type="number" class="qty w-full bg-gray-900 border border-gray-600 p-1" value="1" min="0"></td>
    <td class="border border-gray-600 p-2"><input type="number" class="price w-full bg-gray-900 border border-gray-600 p-1" value="0" min="0"></td>
    <td class="border border-gray-600 p-2 total">0</td>
    <td class="border border-gray-600 p-2 no-print"><button onclick="removeRow(this)" class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded">🗑️</button></td>
  `;
  reindexRows();
  row.querySelector('.qty').addEventListener('input', calcTotals);
  row.querySelector('.price').addEventListener('input', calcTotals);
  calcTotals();
}

function removeRow(btn) {
  btn.closest('tr').remove();
  reindexRows();
  calcTotals();
}

function reindexRows(){
  document.querySelectorAll('#invoiceItems tr').forEach((tr, i)=>{
    const first = tr.querySelector('td');
    if(first) first.textContent = (i+1).toString();
  });
}

// ====== التحكم في التوصيل والشارة + سلوك اسم العميل مع "آجل" ======
function toggleDeliveryFields() {
  const method = document.getElementById('paymentMethod').value;
  const fields = document.getElementById('deliveryFields');
  const status = document.getElementById('statusBadge');

  if (method === 'توصيل منزلي') {
    fields.classList.remove('hidden');
    status.textContent = '🚚 دفع عند الاستلام';
    status.className = 'text-xs px-3 py-1 rounded-full bg-blue-600 font-bold';
  } else if (method === 'آجل') {
    fields.classList.add('hidden');
    status.textContent = '🕒 آجل';
    status.className = 'text-xs px-3 py-1 rounded-full bg-amber-600 font-bold';
  } else if (method === 'فيزا') {
    fields.classList.add('hidden');
    status.textContent = '💳 مدفوع ببطاقة';
    status.className = 'text-xs px-3 py-1 rounded-full bg-emerald-600 font-bold';
  } else {
    fields.classList.add('hidden');
    status.textContent = '✅ مدفوعة بالكامل';
    status.className = 'text-xs px-3 py-1 rounded-full bg-green-600 font-bold';
  }

  // اجعل اسم العميل للقراءة فقط في حالة "آجل" كي يُفتح المودال عند الضغط
  if (method === 'آجل') {
    customerNameInput.readOnly = true;
    customerHint.classList.remove('hidden');
  } else {
    customerNameInput.readOnly = false;
    customerHint.classList.add('hidden');
  }

  // إعادة حساب الصافي لإضافة/إزالة التوصيل
  calcTotals();
}

function resetForm(){
  document.getElementById('invoiceNo').value = '1001';
  document.getElementById('invoiceDate').value = '';
  document.getElementById('customerName').value = '';
  document.getElementById('paymentMethod').value = 'كاش';
  toggleDeliveryFields();

  // إفراغ الجدول
  const tbody = document.getElementById('invoiceItems');
  tbody.innerHTML = '';
  const row = document.createElement('tr');
  row.innerHTML = `
    <td class="border border-gray-600 p-2">1</td>
    <td class="border border-gray-600 p-2"><input type="text" class="w-full bg-gray-900 border border-gray-600 p-1" placeholder="اسم المنتج"></td>
    <td class="border border-gray-600 p-2"><input type="text" class="w-full bg-gray-900 border border-gray-600 p-1" placeholder="كود"></td>
    <td class="border border-gray-600 p-2"><input type="date" class="w-full bg-gray-900 border border-gray-600 p-1"></td>
    <td class="border border-gray-600 p-2"><input type="date" class="w-full bg-gray-900 border border-gray-600 p-1"></td>
    <td class="border border-gray-600 p-2"><input type="number" class="qty w-full bg-gray-900 border border-gray-600 p-1" value="1" min="0"></td>
    <td class="border border-gray-600 p-2"><input type="number" class="price w-full bg-gray-900 border border-gray-600 p-1" value="0" min="0"></td>
    <td class="border border-gray-600 p-2 total">0</td>
    <td class="border border-gray-600 p-2 no-print"><button onclick="removeRow(this)" class="bg-red-600 hover:bg-red-700 text-white px-2 py-1 rounded">🗑️</button></td>
  `;
  tbody.appendChild(row);

  document.getElementById('discount').value = 0;
  document.getElementById('deliveryAddress').value = '';
  document.getElementById('deliveryPhone').value = '';
  document.getElementById('deliveryNotes').value = '';
  document.getElementById('deliveryFee').value = 30;
  document.getElementById('deliveryETA').value = 'من 1 إلى 3 ساعات';

  row.querySelector('.qty').addEventListener('input', calcTotals);
  row.querySelector('.price').addEventListener('input', calcTotals);
  calcTotals();
}

// ====== Events ======
['input','change'].forEach(evt=>{
  document.addEventListener(evt, function(e){
    if (e.target.matches('#discount, #deliveryFee')) calcTotals();
  });
});
document.getElementById('paymentMethod').addEventListener('change', toggleDeliveryFields);
document.querySelectorAll('.qty, .price').forEach(el => el.addEventListener('input', calcTotals));

// تهيئة أولية
toggleDeliveryFields();
calcTotals();
</script>

</body>
</html>
