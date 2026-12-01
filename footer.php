</main>
<footer>© <?= date('Y') ?> EzyBuy — Mua sắm dễ dàng.<?php if (in_array($_SERVER["REMOTE_ADDR"], ["127.0.0.1", "::1"])): ?> · <a href="admin.php">Quản trị</a> · <a href="images.php">Quản lý ảnh</a><?php endif; ?></footer>
<div id="toasts"></div>
<button id="up" aria-label="Lên đầu trang">↑</button>
<section class="support-chat" id="support-chat" aria-label="Hỗ trợ khách hàng">
  <button class="support-chat__toggle" id="support-chat-toggle" type="button" aria-expanded="false" aria-controls="support-chat-panel">
    <span class="support-chat__icon" aria-hidden="true">💬</span>
    <span>Hỗ trợ</span>
  </button>
  <div class="support-chat__panel" id="support-chat-panel" hidden>
    <header class="support-chat__header">
      <div>
        <strong>Trợ lý EzyBuy</strong>
        <span><i></i> Sẵn sàng hỗ trợ</span>
      </div>
      <button id="support-chat-close" type="button" aria-label="Đóng cửa sổ hỗ trợ">×</button>
    </header>
    <div class="support-chat__messages" id="support-chat-messages" role="log" aria-live="polite">
      <div class="support-message support-message--bot">Xin chào! Tôi có thể giúp bạn tìm sản phẩm, tra cứu đơn hàng hoặc hướng dẫn mua hàng.</div>
    </div>
    <div class="support-chat__quick" aria-label="Câu hỏi gợi ý">
      <button type="button" data-chat="Sản phẩm đang bán chạy">Sản phẩm hot</button>
      <button type="button" data-chat="Thời gian giao hàng">Giao hàng</button>
      <button type="button" data-chat="Cách thanh toán">Thanh toán</button>
      <button type="button" data-chat="Hướng dẫn đặt hàng">Cách đặt hàng</button>
    </div>
    <form class="support-chat__form" id="support-chat-form">
      <input id="support-chat-input" name="message" type="text" placeholder="Nhập câu hỏi..." autocomplete="off" aria-label="Nội dung câu hỏi" required maxlength="500">
      <button type="submit" aria-label="Gửi tin nhắn">➤</button>
    </form>
  </div>
</section>
</body></html>
