my $old = <<'OLD';
                if ($isown) {
                    $this->updateitem(
OLD
chop $old;
my $new = <<'NEW';
                if (true) {
                    $this->updateitem(
NEW
chop $new;
s/\Q$old\E/$new/ or die "S19 did not match";
