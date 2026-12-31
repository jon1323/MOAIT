
<?php
session_start();
require_once "includes/db.php";

$postId = (int)($_GET["id"] ?? 0);

if ($postId <= 0) {
    exit("잘못된 게시글 번호입니다.");
}

// 게시글 및 작성자 조회
$stmt = $pdo->prepare(
    "SELECT
        p.*,
        u.nickname,
        (SELECT COUNT(*)
         FROM participants pt
         WHERE pt.post_id = p.post_id) AS current_people
     FROM posts p
     JOIN users u ON p.user_id = u.user_id
     WHERE p.post_id = ?"
);

$stmt->execute([$postId]);
$post = $stmt->fetch();

if (!$post) {
    exit("게시글을 찾을 수 없습니다.");
}

// 모집 현황 계산
$currentPeople = (int)$post["current_people"];
$capacity = (int)$post["capacity"];

$isLoggedIn = isset($_SESSION["user_id"]);
$isApplied = false;

// 현재 로그인한 회원의 참여 여부 확인
if ($isLoggedIn) {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*)
         FROM participants
         WHERE post_id = ? AND user_id = ?"
    );

    $stmt->execute([
        $postId,
        (int)$_SESSION["user_id"]
    ]);

    $isApplied = (int)$stmt->fetchColumn() > 0;
}

// 모집 마감 여부 확인
$isExpired = strtotime($post["deadline"]) <= time();
$isFull = $currentPeople >= $capacity;
$isClosed = $isExpired || $isFull;

// 모집 인원 진행률
$percentage = $capacity > 0
    ? min(100, ($currentPeople / $capacity) * 100)
    : 0;

?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>모집글 상세 - 모아잇</title>

    <link rel="stylesheet" href="css/style.css">

    <style>
        /* 게시글 상세 페이지 */

        .detail-card {
            padding: 28px;
            background: rgb(255, 249, 240);
            border-radius: 28px;
        }

        .detail-title {
            margin: 22px 0;
            font-size: 30px;
            line-height: 1.4;
        }

        .detail-info {
            margin: 16px 0;
            font-size: 16px;
        }

        .detail-content {
            min-height: 120px;
            padding: 20px;
            margin: 20px 0;
            background: rgb(255, 234, 209);
            border-radius: 18px;
            line-height: 1.8;
            overflow-wrap: anywhere;
        }

        .detail-card hr {
            border: 0;
            border-top: 2px solid rgb(255, 217, 176);
            margin: 25px 0;
        }

        .detail-actions {
            margin-top: 28px;
        }

        .detail-actions button,
        .action-button {
            display: inline-block;
            padding: 14px 28px;
            background: rgb(59, 32, 24);
            color: rgb(255, 244, 227);
            border-radius: 14px;
            font-weight: 700;
            font-size: 16px;
        }

        .detail-actions button:hover,
        .action-button:hover {
            background: rgb(122, 90, 69);
        }

        .message {
            color: rgb(232, 121, 50);
            font-weight: 700;
            margin: 20px 0;
        }

        @media (max-width: 700px) {
            .page {
                flex-direction: column;
            }

            .sidebar {
                flex-basis: auto;
            }

            .detail-title {
                font-size: 23px;
            }
        }
    </style>

</head>

<body>

<div class="page">

    <!-- 왼쪽 사이드바 -->
    <aside class="sidebar">

        <div class="logo">
            모아잇
        </div>

        <div class="login-box">

            <?php if ($isLoggedIn): ?>

                <p>
                    <?php
                    echo htmlspecialchars(
                        $_SESSION["nickname"] ?? "회원",
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?> 님 환영합니다.
                </p>

                <div class="login-buttons">
                    <a href="my.php" class="dark">마이페이지</a>
                    <a href="logout.php">로그아웃</a>
                </div>

            <?php else: ?>

                <p>모아잇에 오신 것을 환영합니다.</p>

                <div class="login-buttons">
                    <a href="login.php" class="dark">로그인</a>
                    <a href="join.php">회원가입</a>
                </div>

            <?php endif; ?>

        </div>

        <nav class="menu">

            <h2>MENU</h2>

            <a href="index.php">모집글 목록</a>
            <a href="write.php">모집글 작성</a>

        </nav>

        <nav class="menu my">

            <h2>MY PAGE</h2>

            <a href="my.php">내가 참여한 글</a>

        </nav>

    </aside>


    <!-- 오른쪽 콘텐츠 -->
    <div class="content">

        <!-- 상단 배너 -->
        <section class="banner">

            <div>
                <h1>모집글 상세</h1>

                <p>
                    관심 있는 모집글을 확인하고
                    함께할 팀에 참여해 보세요.
                </p>
            </div>

        </section>


        <!-- 게시글 내용 -->
        <main>

            <div class="list-top">

                <h2>게시글 정보</h2>

                <a href="index.php">
                    ← 모집글 목록
                </a>

            </div>


            <div class="detail-card">

                <!-- 카테고리 및 모집 상태 -->
                <div class="card-row">

                    <span>
                        <?php
                        echo htmlspecialchars(
                            $post["category"],
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>
                    </span>

                    <span class="state">
                        <?php echo $isClosed ? "모집 완료" : "모집 중"; ?>
                    </span>

                </div>


                <!-- 게시글 제목 -->
                <h2 class="detail-title">

                    <?php
                    echo htmlspecialchars(
                        $post["title"],
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </h2>


                <!-- 작성자 -->
                <p class="detail-info">

                    작성자:

                    <?php
                    echo htmlspecialchars(
                        $post["nickname"],
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </p>


                <hr>


                <!-- 게시글 내용 -->
                <div class="detail-content">

                    <?php
                    echo nl2br(
                        htmlspecialchars(
                            $post["content"],
                            ENT_QUOTES,
                            "UTF-8"
                        )
                    );
                    ?>

                </div>


                <hr>


                <!-- 모집 현황 -->
                <h3>모집 현황</h3>

                <p class="detail-info">

                    참여 인원:

                    <strong>
                        <?php echo $currentPeople; ?>
                        /
                        <?php echo $capacity; ?>명
                    </strong>

                </p>


                <!-- 모집 진행률 -->
                <div class="bar">

                    <div style="width: <?php echo $percentage; ?>%;"></div>

                </div>


                <!-- 마감 날짜 -->
                <p class="detail-info">

                    마감 날짜:

                    <?php
                    echo htmlspecialchars(
                        $post["deadline"],
                        ENT_QUOTES,
                        "UTF-8"
                    );
                    ?>

                </p>


                <!-- 모집 상태 -->
                <p class="detail-info">

                    모집 상태:

                    <strong>
                        <?php echo $isClosed ? "모집 완료" : "모집 중"; ?>
                    </strong>

                </p>


                <!-- 처리 결과 메시지 -->
                <?php if (isset($_GET["message"])): ?>

                    <p class="message">

                        <?php
                        echo htmlspecialchars(
                            $_GET["message"],
                            ENT_QUOTES,
                            "UTF-8"
                        );
                        ?>

                    </p>

                <?php endif; ?>


                <!-- 참여 신청 및 취소 -->
                <div class="detail-actions">

                    <?php if (!$isLoggedIn): ?>

                        <p>
                            참여하려면 로그인이 필요합니다.
                        </p>

                        <a href="login.php" class="action-button">
                            로그인하기
                        </a>


                    <?php elseif ($isApplied): ?>

                        <form
                            action="process/apply_process.php"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="post_id"
                                value="<?php echo $postId; ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="cancel"
                            >

                            <button type="submit">
                                참여 취소
                            </button>

                        </form>


                    <?php elseif (!$isClosed): ?>

                        <form
                            action="process/apply_process.php"
                            method="POST"
                        >

                            <input
                                type="hidden"
                                name="post_id"
                                value="<?php echo $postId; ?>"
                            >

                            <input
                                type="hidden"
                                name="action"
                                value="apply"
                            >

                            <button type="submit">
                                참여 신청
                            </button>

                        </form>


                    <?php else: ?>

                        <p>
                            모집이 마감되었습니다.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </main>

    </div>

</div>

</body>
</html>
