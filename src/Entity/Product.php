<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Enum\LicenceCategoryEnum;
use App\Entity\Interface\DisableableInterface;
use App\Entity\Interface\SoftDeletableInterface;
use App\Entity\Interface\UploadableInterface;
use App\Entity\Trait\DisableableTrait;
use App\Entity\Trait\SoftDeletableTrait;
use App\Model\SellingPrice;
use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product implements UploadableInterface, SoftDeletableInterface, DisableableInterface
{
    use SoftDeletableTrait;
    use DisableableTrait;

    #[ORM\Column(type: 'integer')]
    #[ORM\Id, ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private string $name = '';

    #[ORM\Column(type: 'text')]
    private string $content = '';

    #[ORM\Column(type: 'string', length: 255)]
    private string $filename = '';

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $price = null;

    #[ORM\OneToMany(targetEntity: OrderLine::class, mappedBy: 'product')]
    private Collection $orderLines;

    #[ORM\ManyToMany(targetEntity: Size::class, inversedBy: 'products')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'id', nullable: false)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $sizes;

    #[ORM\Column(type: 'string', length: 25)]
    private string $ref = '';

    #[ORM\Column(type: 'float', nullable: true)]
    private ?float $discountPrice = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $discountTitle = null;

    #[ORM\Column(type: 'string', enumType:LicenceCategoryEnum::class, options:['default' => LicenceCategoryEnum::UNDEFINED->value])]
    private LicenceCategoryEnum $category = LicenceCategoryEnum::UNDEFINED;

    public function __construct()
    {
        $this->orderLines = new ArrayCollection();
        $this->sizes = new ArrayCollection();
    }

    public function __toString(): string
    {
        return $this->name;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;

        return $this;
    }

    public function getFilename(): ?string
    {
        return $this->filename;
    }

    public function setFilename(string $filename): self
    {
        $this->filename = $filename;

        return $this;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice(?float $price): self
    {
        $this->price = $price;

        return $this;
    }

    /**
     * @return Collection|OrderLine[]
     */
    public function getOrderLines(): Collection
    {
        return $this->orderLines;
    }

    public function addOrderLine(OrderLine $orderLine): self
    {
        if (!$this->orderLines->contains($orderLine)) {
            $this->orderLines[] = $orderLine;
            $orderLine->setProduct($this);
        }

        return $this;
    }

    public function removeOrderLine(OrderLine $orderLine): self
    {
        if ($this->orderLines->removeElement($orderLine)) {
            // set the owning side to null (unless already changed)
            if ($orderLine->getProduct() === $this) {
                $orderLine->setProduct(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection|Size[]
     */
    public function getSizes(): Collection
    {
        return $this->sizes;
    }

    public function addSize(Size $size): self
    {
        if (!$this->sizes->contains($size)) {
            $this->sizes[] = $size;
        }

        return $this;
    }

    public function removeSize(Size $size): self
    {
        $this->sizes->removeElement($size);

        return $this;
    }

    public function getRef(): ?string
    {
        return $this->ref;
    }

    public function setRef(string $ref): self
    {
        $this->ref = $ref;

        return $this;
    }

    public function getDiscountPrice(): ?float
    {
        return $this->discountPrice;
    }

    public function getSellingPrice(?User $user): SellingPrice
    {
        if (!$user instanceof Member) {
            return new SellingPrice($this->price);
        }

        $isSchoolCategory = LicenceCategoryEnum::SCHOOL === $this->getCategory();
        $hasLastLicenceSchool = LicenceCategoryEnum::SCHOOL === $user->getLastLicence()?->getCategory();
        if ($isSchoolCategory && $hasLastLicenceSchool) {
            return new SellingPrice(
                amount: $this->discountPrice,
                reason: $this->getDiscountTitle(),
                basePrice: $this->price,
            );
        }

        return new SellingPrice($this->price);
    }

    public function setDiscountPrice(?float $discountPrice): self
    {
        $this->discountPrice = $discountPrice;

        return $this;
    }

    public function getDiscountTitle(): ?string
    {
        return $this->discountTitle;
    }

    public function setDiscountTitle(?string $discountTitle): self
    {
        $this->discountTitle = $discountTitle;

        return $this;
    }

    public function getCategory(): LicenceCategoryEnum
    {
        return $this->category;
    }

    public function setCategory(LicenceCategoryEnum $category): self
    {
        $this->category = $category;

        return $this;
    }
}
