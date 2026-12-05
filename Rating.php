<?php
class Rating
{
    private $id;
    private $user_id;
    private $game_id;
    private $score;
    private $is_favorite;
    private $created_at;

    public function __construct($user_id, $game_id, $score, $is_favorite = false, $id = null, $created_at = null)
    {
        $this->id = $id;
        $this->user_id = $user_id;
        $this->game_id = $game_id;
        $this->score = $score;
        $this->is_favorite = (bool) $is_favorite;
        $this->created_at = $created_at;
    }


    public function getId()
    {
        return $this->id;
    }

    public function setId($id)
    {
        $this->id = $id;
    }

    public function getUserId()
    {
        return $this->user_id;
    }

    public function setUserId($user_id)
    {
        $this->user_id = $user_id;
    }

    public function getGameId()
    {
        return $this->game_id;
    }

    public function setGameId($game_id)
    {
        $this->game_id = $game_id;
    }

    public function getScore()
    {
        return $this->score;
    }

    public function setScore($score)
    {
        if ($score >= 1 && $score <= 10) {
            $this->score = $score;
        } else {
            throw new InvalidArgumentException("Оценка должна быть от 1 до 10");
        }
    }

    public function getIsFavorite()
    {
        return $this->is_favorite;
    }

    public function setIsFavorite($is_favorite)
    {
        $this->is_favorite = (bool) $is_favorite;
    }

    public function getCreatedAt()
    {
        return $this->created_at;
    }

    public function setCreatedAt($created_at)
    {
        $this->created_at = $created_at;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'game_id' => $this->game_id,
            'score' => $this->score,
            'is_favorite' => $this->is_favorite,
            'created_at' => $this->created_at
        ];
    }
}
?>