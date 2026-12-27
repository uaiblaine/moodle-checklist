my $old = <<'OLD';
                    $changeditems[] = $it;

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "E03 did not match";
