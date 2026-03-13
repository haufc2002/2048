(() => {
  const cfg = window.EPProofCapture;
  if (!cfg) return;

  const el = (id) => document.getElementById(id);
  const video = el('ep-video');
  const canvas = el('ep-canvas');
  const preview = el('ep-preview');
  const startBtn = el('ep-start-camera');
  const captureBtn = el('ep-capture');
  const retakeBtn = el('ep-retake');
  const saveBtn = el('ep-save');
  const note = el('ep-note');
  const categories = el('ep-categories');
  const addCategoryBtn = el('ep-add-category');
  const geo = el('ep-geo');
  const message = el('ep-message');

  let stream;
  let imageData = '';

  const setMessage = (text, ok = true) => {
    message.textContent = text;
    message.className = ok ? 'ok' : 'error';
  };

  const renderCategories = () => {
    categories.innerHTML = '';
    cfg.categories.forEach((c) => {
      const option = document.createElement('option');
      option.value = String(c.id);
      option.textContent = c.name;
      categories.appendChild(option);
    });
  };

  const getSelectedCategories = () =>
    Array.from(categories.selectedOptions).map((opt) => Number(opt.value));

  const startCamera = async () => {
    try {
      stream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'environment' },
        audio: false,
      });
      video.srcObject = stream;
      captureBtn.disabled = false;
      setMessage('Camera đã sẵn sàng.');
    } catch (err) {
      setMessage('Không thể mở camera. Vui lòng kiểm tra quyền truy cập.', false);
    }
  };

  const capture = () => {
    const w = video.videoWidth;
    const h = video.videoHeight;
    if (!w || !h) {
      setMessage('Camera chưa sẵn sàng để chụp.', false);
      return;
    }

    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0, w, h);
    imageData = canvas.toDataURL('image/jpeg', 0.9);

    preview.src = imageData;
    preview.classList.remove('ep-hidden');
    video.classList.add('ep-hidden');
    retakeBtn.classList.remove('ep-hidden');
    saveBtn.disabled = false;
  };

  const retake = () => {
    imageData = '';
    preview.classList.add('ep-hidden');
    video.classList.remove('ep-hidden');
    retakeBtn.classList.add('ep-hidden');
    saveBtn.disabled = true;
  };

  const createCategory = async () => {
    const name = window.prompt('Nhập tên danh mục mới:');
    if (!name) return;

    const res = await fetch(`${cfg.restUrl}/categories`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': cfg.nonce,
      },
      body: JSON.stringify({ name }),
    });

    const data = await res.json();
    if (!res.ok) {
      setMessage(data.message || 'Không thể tạo danh mục.', false);
      return;
    }

    cfg.categories.push(data);
    renderCategories();
    setMessage('Đã tạo danh mục mới.');
  };

  const saveProof = async () => {
    if (!imageData) {
      setMessage('Bạn cần chụp ảnh trước khi lưu.', false);
      return;
    }

    saveBtn.disabled = true;
    setMessage('Đang tải ảnh lên...');

    let lat = '';
    let lng = '';

    if (geo.checked && navigator.geolocation) {
      try {
        const pos = await new Promise((resolve, reject) => {
          navigator.geolocation.getCurrentPosition(resolve, reject, {
            enableHighAccuracy: true,
            timeout: 5000,
          });
        });
        lat = String(pos.coords.latitude);
        lng = String(pos.coords.longitude);
      } catch (err) {
        setMessage('Không lấy được vị trí GPS, hệ thống sẽ lưu ảnh không kèm vị trí.', false);
      }
    }

    const res = await fetch(`${cfg.restUrl}/upload`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-WP-Nonce': cfg.nonce,
      },
      body: JSON.stringify({
        image: imageData,
        note: note.value,
        categories: getSelectedCategories(),
        lat,
        lng,
      }),
    });

    const data = await res.json();
    if (!res.ok) {
      setMessage(data.message || 'Lỗi lưu ảnh chứng cứ.', false);
      saveBtn.disabled = false;
      return;
    }

    setMessage('✅ Lưu ảnh thành công. ID: ' + data.postId);
    note.value = '';
    retake();
    saveBtn.disabled = false;
  };

  renderCategories();

  startBtn?.addEventListener('click', startCamera);
  captureBtn?.addEventListener('click', capture);
  retakeBtn?.addEventListener('click', retake);
  addCategoryBtn?.addEventListener('click', createCategory);
  saveBtn?.addEventListener('click', saveProof);

  window.addEventListener('beforeunload', () => {
    if (stream) {
      stream.getTracks().forEach((t) => t.stop());
    }
  });
})();
