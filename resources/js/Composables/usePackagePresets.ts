export function usePackagePresets() {
  const formatPrice = (price: number | string | null | undefined): string => {
    if (price === null || price === undefined || price === "" || Number(price) <= 0) {
      return "Gratis / TBD";
    }
    return "Rp " + Number(price).toLocaleString("id-ID");
  };

  return {
    formatPrice,
  };
}
