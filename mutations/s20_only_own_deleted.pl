my $old = <<'OLD';
                if ($isown) {
                    $this->deleteitem(
OLD
chop $old;
my $new = <<'NEW';
                if (true) {
                    $this->deleteitem(
NEW
chop $new;
s/\Q$old\E/$new/ or die "S20 did not match";
