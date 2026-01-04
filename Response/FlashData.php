<?php

namespace Response;

//フォームとかでログインの成否メッセージをリダイレクト先で表示できるようにセッションを使う
class FlashData
{
    public static function setFlashData(string $name, string $data): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $_SESSION["flash"][$name] = $data;
    }

    public static function getFlashData(string $name): mixed
    {
        if (session_status() === PHP_SESSION_NONE) session_start();

        if (isset($_SESSION["flash"][$name])) {
            $message = $_SESSION["flash"][$name];
            unset($_SESSION['flash'][$name]); //unsetしないとやり直して成功した後も前のエラーが表示される
            return $message;
        }
        return null;
    }
}
