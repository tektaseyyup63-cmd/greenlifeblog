<h1>GreenLife bülten aboneliği</h1>
<p>GreenLife bültenine kaydolmak için e-posta adresinizi doğrulayın. Bu bağlantı 24 saat geçerlidir.</p>
<p><a href="{{ route('newsletter.confirm.form', [$subscription, $verificationToken]) }}">Aboneliğimi doğrula</a></p>
<p>Bu kaydı siz başlatmadıysanız e-postayı yok sayabilirsiniz. İsterseniz <a href="{{ route('newsletter.unsubscribe.form', [$subscription, $unsubscribeToken]) }}">abonelik isteğini iptal edin</a>.</p>
