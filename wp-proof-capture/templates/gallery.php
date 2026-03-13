<?php
$base_url = get_permalink();
?>
<div class="ep-proof-wrap ep-gallery-wrap">
    <div class="ep-proof-card ep-gallery-card">
        <h3>🖼️ Thư viện ảnh chứng cứ</h3>
        <p class="ep-sub">Xem lại ảnh đã chụp, lọc theo danh mục và tìm kiếm nhanh theo ghi chú.</p>

        <form method="get" class="ep-gallery-filters">
            <input type="hidden" name="page_id" value="<?php echo esc_attr((string) get_the_ID()); ?>">
            <input
                type="text"
                name="ep_keyword"
                placeholder="Tìm theo ghi chú..."
                value="<?php echo esc_attr($keyword); ?>"
            >

            <select name="ep_category">
                <option value="">Tất cả danh mục</option>
                <?php foreach (is_array($terms) ? $terms : [] as $term) : ?>
                    <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($selected_category, $term->slug); ?>>
                        <?php echo esc_html($term->name); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="ep-filter-actions">
                <button type="submit" class="primary">Lọc</button>
                <a href="<?php echo esc_url($base_url); ?>" class="ep-link-reset">Đặt lại</a>
            </div>
        </form>

        <?php if ($proof_query->have_posts()) : ?>
            <div class="ep-gallery-grid">
                <?php while ($proof_query->have_posts()) : $proof_query->the_post(); ?>
                    <?php
                    $post_id = get_the_ID();
                    $thumb = get_the_post_thumbnail_url($post_id, 'medium_large');
                    $full = get_the_post_thumbnail_url($post_id, 'full');
                    $lat = get_post_meta($post_id, '_ep_location_lat', true);
                    $lng = get_post_meta($post_id, '_ep_location_lng', true);
                    $post_terms = get_the_terms($post_id, 'ep_proof_category');
                    ?>
                    <article class="ep-proof-item">
                        <?php if ($thumb) : ?>
                            <button
                                type="button"
                                class="ep-lightbox-trigger"
                                data-image="<?php echo esc_url($full ?: $thumb); ?>"
                                data-title="<?php echo esc_attr(get_the_title()); ?>"
                            >
                                <img src="<?php echo esc_url($thumb); ?>" alt="<?php echo esc_attr(get_the_title()); ?>">
                            </button>
                        <?php endif; ?>

                        <div class="ep-proof-meta">
                            <h4><?php echo esc_html(get_the_title()); ?></h4>
                            <p class="ep-proof-time"><?php echo esc_html(get_the_date('d/m/Y H:i')); ?></p>

                            <?php if (!empty(get_the_content())) : ?>
                                <p class="ep-proof-note"><?php echo esc_html(get_the_content()); ?></p>
                            <?php endif; ?>

                            <?php if (!empty($post_terms) && !is_wp_error($post_terms)) : ?>
                                <div class="ep-chip-list">
                                    <?php foreach ($post_terms as $post_term) : ?>
                                        <span class="ep-chip"><?php echo esc_html($post_term->name); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($lat && $lng) : ?>
                                <p class="ep-proof-location">GPS: <?php echo esc_html($lat . ', ' . $lng); ?></p>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>

            <?php if ((int) $proof_query->max_num_pages > 1) : ?>
                <div class="ep-pagination">
                    <?php for ($i = 1; $i <= (int) $proof_query->max_num_pages; $i++) : ?>
                        <?php
                        $page_link = add_query_arg([
                            'ep_page' => $i,
                            'ep_category' => $selected_category,
                            'ep_keyword' => $keyword,
                        ], $base_url);
                        ?>
                        <a href="<?php echo esc_url($page_link); ?>" class="<?php echo $i === (int) $current_page ? 'active' : ''; ?>">
                            <?php echo esc_html((string) $i); ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <div class="ep-empty-state">
                <p>Chưa có ảnh nào phù hợp bộ lọc hiện tại.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div id="ep-lightbox" class="ep-lightbox ep-hidden" role="dialog" aria-modal="true" aria-label="Xem ảnh lớn">
    <button type="button" class="ep-lightbox-close" aria-label="Đóng">×</button>
    <img id="ep-lightbox-image" src="" alt="Xem ảnh chứng cứ" />
</div>

<script>
(function () {
  const lightbox = document.getElementById('ep-lightbox');
  const lightboxImage = document.getElementById('ep-lightbox-image');
  const closeBtn = document.querySelector('.ep-lightbox-close');
  const triggers = document.querySelectorAll('.ep-lightbox-trigger');

  const closeLightbox = () => {
    lightbox.classList.add('ep-hidden');
    lightboxImage.src = '';
  };

  triggers.forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const image = trigger.getAttribute('data-image');
      const title = trigger.getAttribute('data-title');
      if (!image) {
        return;
      }
      lightboxImage.src = image;
      lightboxImage.alt = title || 'Xem ảnh chứng cứ';
      lightbox.classList.remove('ep-hidden');
    });
  });

  closeBtn?.addEventListener('click', closeLightbox);
  lightbox?.addEventListener('click', (event) => {
    if (event.target === lightbox) {
      closeLightbox();
    }
  });
})();
</script>
