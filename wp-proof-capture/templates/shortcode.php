<div class="ep-proof-wrap">
  <div class="ep-proof-card">
    <h3>📸 Chụp ảnh chứng cứ</h3>
    <p class="ep-sub">Lưu ảnh hiện trường, biên bản bàn giao, hoặc chứng từ ngay tại chỗ.</p>

    <div class="ep-camera">
      <video id="ep-video" autoplay playsinline></video>
      <canvas id="ep-canvas" class="ep-hidden"></canvas>
      <img id="ep-preview" class="ep-hidden" alt="Xem trước ảnh chứng cứ" />
    </div>

    <div class="ep-actions">
      <button type="button" id="ep-start-camera">Mở camera</button>
      <button type="button" id="ep-capture" class="primary" disabled>Chụp ảnh</button>
      <button type="button" id="ep-retake" class="ep-hidden">Chụp lại</button>
    </div>

    <div class="ep-form">
      <label for="ep-note">Ghi chú</label>
      <textarea id="ep-note" rows="3" placeholder="Ví dụ: Đã giao lúc 10:42, khách nhận trực tiếp..."></textarea>

      <label for="ep-categories">Danh mục ảnh (chọn nhiều)</label>
      <select id="ep-categories" multiple></select>
      <button type="button" id="ep-add-category" class="link">+ Tạo danh mục mới</button>

      <label><input type="checkbox" id="ep-geo" /> Đính kèm vị trí GPS</label>
    </div>

    <button type="button" id="ep-save" class="primary full" disabled>Lưu ảnh chứng cứ</button>
    <p id="ep-message" role="status"></p>
  </div>
</div>
