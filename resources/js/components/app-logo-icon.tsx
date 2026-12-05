import Logo from "@/components/images/ptc-logo.png";

export default function AppLogoIcon({ className = "" }: { className?: string }) {
  return (
    <img
      src={Logo}
      alt="PTC Logo"
      className={`h-auto object-contain ${className}`}
    />
  );
}