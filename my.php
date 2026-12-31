<?php
session_start();
require_once "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    exit("로그인이 필요합니다. <a href='login.php'>로그인하기</a>");
}

$userId = (int)$_SESSION["user_id"];

// 내가 참여한 게시글 조회
$stmt = $pdo->prepare(
    "SELECT
        p.post_id,
        p.category,
        p.title,
        p.content,
        p.capacity,
        p.deadline,
        u.nickname,
        (SELECT COUNT(*)
         FROM participants pt2
         WHERE pt2.post_id = p.post_id) AS current_people
     FROM participants pt
     JOIN posts p ON pt.post_id = p.post_id
     JOIN users u ON p.user_id = u.user_id
     WHERE pt.user_id = ?
     ORDER BY p.post_id DESC"
);

$stmt->execute([$userId]);
$myPosts = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="ko">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>내가 참여한 글 - 모아잇</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="page">

    <!-- 왼쪽 사이드바 -->
    <aside class="sidebar">

        <div class="logo">
            모아잇
        </div>

        <div class="login-box">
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
        </div>

        <nav class="menu">

            <h2>MENU</h2>

            <a href="index.php">모집글 목록</a>
            <a href="write.php">모집글 작성</a>

        </nav>

        <nav class="menu my">

            <h2>MY PAGE</h2>

            <a href="my.php" class="active">내가 참여한 글</a>

        </nav>

    </aside>


    <!-- 오른쪽 콘텐츠 -->
    <div class="content">

        <section class="banner">

            <div>
                <h1>나의 참여 내역</h1>
                <p>
                    내가 참여하고 있는 스터디와 공모전을 확인해 보세요.
                </p>
            </div>

        </section>


        <main>

            <div class="list-top">
                <h2>내가 참여한 글</h2>
            </div>

            <?php if (count($myPosts) === 0): ?>

                <p>아직 참여한 모집글이 없습니다.</p>

            <?php else: ?>

                <div class="cards">

                    <?php foreach ($myPosts as $post): ?>

                        <?php
                        $currentPeople = (int)$post["current_people"];
                        $capacity = (int)$post["capacity"];

                        $isClosed =
                            $currentPeople >= $capacity ||
                            strtotime($post["deadline"]) <= time();

                        $percentage = $capacity > 0
                            ? min(100, ($currentPeople / $capacity) * 100)
                            : 0;
                        ?>

                        <div class="card <?php echo $isClosed ? 'done' : ''; ?>">

                            <div class="card-row">

                                <span>
                                    <?php echo htmlspecialchars(
                                        $post["category"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ); ?>
                                </span>

                                <span class="state">
                                    <?php echo $isClosed ? "모집 완료" : "모집 중"; ?>
                                </span>

                            </div>

                            <div class="title">
                                <?php echo htmlspecialchars(
                                    $post["title"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </div>

                            <p>
                                작성자:
                                <?php echo htmlspecialchars(
                                    $post["nickname"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </p>

                            <p>
                                참여 인원:
                                <?php echo $currentPeople; ?>
                                /
                                <?php echo $capacity; ?>명
                            </p>

                            <div class="bar">
                                <div style="width: <?php echo $percentage; ?>%;"></div>
                            </div>

                            <p>
                                마감 날짜:
                                <?php echo htmlspecialchars(
                                    $post["deadline"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </p>

                            <a href="view.php?id=<?php echo (int)$post["post_id"]; ?>">
                                게시글 상세 보기 →
                            </a>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </main>

    </div>

</div>

</body>
</html>