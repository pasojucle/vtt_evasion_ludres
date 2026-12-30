<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Enum\ContentMediaType;
use App\Repository\ContentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContentRepository::class)]
class Content
{
    #[ORM\Id]
    #[ORM\Column]
    private ?string $id = null;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $parameters = null;

    /**
     * @var Collection<int, ContentArticle>
     */
    #[ORM\OneToMany(targetEntity: ContentArticle::class, mappedBy: 'content')]
    private Collection $articles;

    /**
     * @var ArrayCollection <Background>
     */
    #[ORM\ManyToMany(targetEntity: Background::class, inversedBy: 'contents')]
    private Collection $backgrounds;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $youtubeEmbed = null;

    #[ORM\Column(type: 'string', enumType: ContentMediaType::class, options: ['default' => ContentMediaType::NONE->value])]
    private ContentMediaType $mediaType = ContentMediaType::NONE;

    /**
     * @var Collection<int, ContentWidget>
     */
    #[ORM\OneToMany(targetEntity: ContentWidget::class, mappedBy: 'content')]
    private Collection $widgets;

    #[ORM\Column(length: 255)]
    private ?string $title = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $youtubeEmbedUrl = null;

    public function __construct()
    {
        $this->articles = new ArrayCollection();
        $this->backgrounds = new ArrayCollection();
        $this->widgets = new ArrayCollection();
    }

    public function __tostring(): string
    {
        return $this->title;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getParameters(): ?array
    {
        return $this->parameters;
    }

    public function setParameters(?array $parameters): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    /**
     * @return Collection<int, ContentArticle>
     */
    public function getArticles(): Collection
    {
        return $this->articles;
    }

    public function addArticle(ContentArticle $article): static
    {
        if (!$this->articles->contains($article)) {
            $this->articles->add($article);
            $article->setContent($this);
        }

        return $this;
    }

    public function removeArticle(ContentArticle $article): static
    {
        if ($this->articles->removeElement($article)) {
            // set the owning side to null (unless already changed)
            if ($article->getContent() === $this) {
                $article->setContent(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Background>
     */
    public function getBackgrounds(): Collection
    {
        return $this->backgrounds;
    }

    public function addBackground(Background $background): self
    {
        if (!$this->backgrounds->contains($background)) {
            $this->backgrounds[] = $background;
        }

        return $this;
    }

    public function removeBackground(Background $background): self
    {
        $this->backgrounds->removeElement($background);

        return $this;
    }

    public function getMediaType(): ContentMediaType
    {
        return $this->mediaType;
    }

    public function setMediaType(ContentMediaType $mediaType): static
    {
        $this->mediaType = $mediaType;

        return $this;
    }

    public function getYoutubeEmbed(): ?string
    {
        return $this->youtubeEmbed;
    }

    public function setYoutubeEmbed(?string $youtubeEmbed): static
    {
        $this->youtubeEmbed = $youtubeEmbed;

        return $this;
    }

    /**
     * @return Collection<int, ContentWidget>
     */
    public function getWidgets(): Collection
    {
        return $this->widgets;
    }

    public function addWidget(ContentWidget $widget): static
    {
        if (!$this->widgets->contains($widget)) {
            $this->widgets->add($widget);
            $widget->setContent($this);
        }

        return $this;
    }

    public function removeWidget(ContentWidget $widget): static
    {
        if ($this->widgets->removeElement($widget)) {
            // set the owning side to null (unless already changed)
            if ($widget->getContent() === $this) {
                $widget->setContent(null);
            }
        }

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getYoutubeEmbedUrl(): ?string
    {
        return $this->youtubeEmbedUrl;
    }

    public function setYoutubeEmbedUrl(?string $youtubeEmbedUrl): static
    {
        $this->youtubeEmbedUrl = $youtubeEmbedUrl;

        return $this;
    }
}
