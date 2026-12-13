<?php
// Only public, sold inventory; never query or render private sale prices or buyers.
function rerSoldEsc($value){return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');}
function rerSoldRows($connection,$tableposts,$tableartists,$limit=6,$offset=0,$random=false){
    $limit=max(1,min(25,(int)$limit));$offset=max(0,(int)$offset);
    // Random selection is opt-in for the homepage only; archive pagination stays stable.
    $order=$random===true?'RAND()':'(p.sold_at IS NULL) ASC,p.sold_at DESC,p.id DESC';
    try{
        $sql="SELECT p.id,p.artist,p.album,p.title,p.picture,p.sold_at,a.name AS artist_name
            FROM $tableposts p LEFT JOIN $tableartists a ON a.id=p.artistid
            WHERE p.active=1 AND p.stock=0
            ORDER BY $order LIMIT $limit OFFSET $offset";
        $result=mysqli_query($connection,$sql);
        $rows=[];
        while($result && ($row=mysqli_fetch_assoc($result))){$rows[]=$row;}
        return $rows;
    }catch(Throwable $e){error_log('Sold showcase inventory unavailable');return [];}
}
function rerSoldCards(array $rows,string $base){
    foreach($rows as $row){
        $artist=trim((string)($row['artist_name']??''));if($artist==='')$artist=trim((string)($row['artist']??''));
        $title=trim((string)($row['album']??''));if($title==='')$title=trim((string)($row['title']??''));if($title==='')$title='CD de colección';
        $picture=trim((string)($row['picture']??''));
        $image=$picture!==''?seoAbsoluteImageUrl($picture):$base.'images/defaultimg.jpg';
        ?>
        <article class="rer-sold-card">
            <div class="rer-sold-cover">
                <img src="<?=rerSoldEsc($image)?>" alt="<?=rerSoldEsc(trim($artist.' - '.$title))?>" loading="lazy" decoding="async" width="300" height="300">
                <span class="rer-sold-stamp">VENDIDO</span>
            </div>
            <h3><?=rerSoldEsc($title)?></h3>
            <?php if($artist!==''):?><p><?=rerSoldEsc($artist)?></p><?php endif;?>
        </article>
        <?php
    }
}
