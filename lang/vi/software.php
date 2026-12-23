<?php

declare(strict_types=1);

return [
    'title' => 'Phần mềm máy chủ',
    'now' => 'Hiện tại: :software',
    'change' => 'Đổi phần mềm',
    'change_to' => 'Đổi sang :software',
    'change_help' => 'Phần mềm khác, phiên bản Minecraft khác hoặc modpack khác.',
    'steps' => [
        'choose' => 'Chọn',
        'backup' => 'Sao lưu',
        'confirm' => 'Xác nhận',
    ],
    'types' => [
        'vanilla' => 'Vanilla',
        'plugins' => 'Plugin',
        'mods' => 'Mod',
        'modpack' => 'Modpack',
    ],
    'egg' => 'Phần mềm',
    'egg_help' => 'Chỉ phần mềm có trên bảng điều khiển này. Quản trị viên thêm trong Admin › Eggs.',
    'version' => 'Phiên bản Minecraft',
    'pack' => 'Modpack',
    'pack_help' => 'ID của gói hoặc liên kết đến trang của gói.',
    'pack_version' => 'Phiên bản',
    'pack_newest' => 'Phiên bản mới nhất',
    'confirm' => 'Nhập :name để xác nhận',
    'warning' => 'Cài phần mềm khác sẽ cài lại máy chủ. Thế giới và tệp vẫn giữ, nhưng plugin hoặc mod có thể không hợp với phần mềm mới. Cần một bản sao lưu thành công trong 30 phút gần nhất và máy chủ phải dừng.',
    'wrong_name' => 'Nhập chính xác tên máy chủ.',
    'installing' => 'Phần mềm mới đang được cài.',
    'failed' => 'Không thể đổi phần mềm. Cài đặt cũ đã được khôi phục.',
    'blocked' => [
        'installing' => 'Chờ máy chủ cài đặt xong.',
        'running' => 'Hãy dừng máy chủ trước.',
        'backup' => 'Hãy sao lưu trước: cần một bản sao lưu thành công trong 30 phút gần nhất.',
    ],
    'invalid' => [
        'egg' => 'Phần mềm này không còn trên bảng điều khiển. Hãy chọn cái khác.',
        'version' => 'Chọn một phiên bản Minecraft.',
        'pack' => 'Nhập ID của gói hoặc liên kết đến trang của gói.',
        'pack_version' => 'Nhập ID của gói hoặc liên kết đến trang của gói.',
    ],
    'backup_name' => 'Phần mềm máy chủ',
    'backup' => [
        'ok' => 'Đã có một bản sao lưu thành công trong 30 phút qua.',
        'create' => 'Tạo bản sao lưu',
        'running' => 'Đang tạo bản sao lưu. Bạn có thể cài khi xong.',
        'started' => 'Đã bắt đầu sao lưu. Có thể mất vài phút.',
        'failed' => 'Không thể bắt đầu sao lưu.',
    ],
];
