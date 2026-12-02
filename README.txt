cart-fix: نسخ الملفات فوق مسارات المشروع نفسها (نفس البنية).

shop-app/config/shop.php                                   (إضافة قسم orders)
shop-app/app/Modules/Orders/Http/Requests/PlaceOrderRequest.php
my-react-app/src/context/CartProvider.jsx
my-react-app/src/shop/CartPage.jsx

بعد النسخ (الكود مخبوز داخل الصورة، فلا بد من إعادة البناء):
  docker compose up -d --build shop-app
